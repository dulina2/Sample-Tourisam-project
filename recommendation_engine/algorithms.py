import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import MinMaxScaler
from typing import List, Dict, Tuple, Optional
import openai
import os
from database import SessionLocal, Package, Booking, User, UserPreference, PackageSimilarity
from datetime import datetime, timedelta
import logging

logger = logging.getLogger(__name__)


class ContentBasedFiltering:
    """Content-based filtering using package attributes"""
    
    def __init__(self):
        self.vectorizer = TfidfVectorizer(stop_words='english', max_features=1000)
        self.scaler = MinMaxScaler()
    
    def extract_features(self, package: Package) -> Dict:
        """Extract numerical and text features from a package"""
        features = {
            'price': package.price or 0,
            'duration_days': package.duration_days or 0,
            'duration_nights': package.duration_nights or 0,
            'destination_id': package.destination_id or 0,
            'featured': 1 if package.featured else 0,
            'views_count': package.views_count or 0,
            'bookings_count': package.bookings_count or 0,
        }
        
        # Text features
        text_features = []
        if package.title:
            text_features.append(package.title)
        if package.description:
            text_features.append(package.description)
        if package.highlights:
            text_features.append(package.highlights)
        
        features['text'] = ' '.join(text_features)
        return features
    
    def calculate_similarity(self, package1: Package, package2: Package) -> float:
        """Calculate similarity between two packages"""
        features1 = self.extract_features(package1)
        features2 = self.extract_features(package2)
        
        # Numerical similarity
        numerical_features = ['price', 'duration_days', 'duration_nights', 'views_count', 'bookings_count']
        vec1 = np.array([features1.get(f, 0) for f in numerical_features])
        vec2 = np.array([features2.get(f, 0) for f in numerical_features])
        
        # Normalize
        vec1_norm = self.scaler.fit_transform(vec1.reshape(-1, 1)).flatten()
        vec2_norm = self.scaler.fit_transform(vec2.reshape(-1, 1)).flatten()
        
        numerical_sim = 1 - np.linalg.norm(vec1_norm - vec2_norm) / len(numerical_features)
        
        # Text similarity
        if features1['text'] and features2['text']:
            tfidf_matrix = self.vectorizer.fit_transform([features1['text'], features2['text']])
            text_sim = cosine_similarity(tfidf_matrix[0:1], tfidf_matrix[1:2])[0][0]
        else:
            text_sim = 0
        
        # Destination match
        destination_match = 1.0 if features1['destination_id'] == features2['destination_id'] else 0.0
        
        # Combined similarity (weighted)
        similarity = (0.4 * numerical_sim + 0.4 * text_sim + 0.2 * destination_match)
        return float(max(0, min(1, similarity)))
    
    def get_user_preferences(self, user_id: int, db) -> Optional[Dict]:
        """Get user preferences from database"""
        user_pref = db.query(UserPreference).filter(UserPreference.user_id == user_id).first()
        if user_pref:
            return {
                'preferred_destinations': user_pref.preferred_destinations or [],
                'preferred_activities': user_pref.preferred_activities or [],
                'min_price': user_pref.min_price,
                'max_price': user_pref.max_price,
                'min_duration': user_pref.min_duration,
                'max_duration': user_pref.max_duration,
                'travel_style': user_pref.travel_style,
                'group_type': user_pref.group_type,
            }
        return None
    
    def get_user_booked_packages(self, user_id: int, db) -> List[Package]:
        """Get packages the user has booked"""
        bookings = db.query(Booking).filter(
            Booking.user_id == user_id,
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        
        package_ids = [b.package_id for b in bookings]
        if not package_ids:
            return []
        
        return db.query(Package).filter(Package.id.in_(package_ids)).all()
    
    def recommend_for_user(self, user_id: int, db, limit: int = 10) -> List[Tuple[Package, float, str]]:
        """Generate content-based recommendations for a user"""
        # Get user's booked packages
        booked_packages = self.get_user_booked_packages(user_id, db)
        if not booked_packages:
            return self.get_popular_packages(db, limit)
        
        # Get user preferences
        user_prefs = self.get_user_preferences(user_id, db)
        
        # Get all available packages (excluding already booked)
        booked_ids = [p.id for p in booked_packages]
        available_packages = db.query(Package).filter(
            Package.status == 'published',
            Package.deleted_at.is_(None),
            ~Package.id.in_(booked_ids)
        ).all()
        
        recommendations = []
        
        for package in available_packages:
            # Calculate similarity with each booked package
            similarities = []
            for booked_pkg in booked_packages:
                sim = self.calculate_similarity(package, booked_pkg)
                similarities.append(sim)
            
            # Use maximum similarity
            max_sim = max(similarities) if similarities else 0
            
            # Apply preference filters
            if user_prefs:
                # Price filter
                if user_prefs['min_price'] and package.price < user_prefs['min_price']:
                    continue
                if user_prefs['max_price'] and package.price > user_prefs['max_price']:
                    continue
                
                # Duration filter
                total_duration = (package.duration_days or 0) + (package.duration_nights or 0)
                if user_prefs['min_duration'] and total_duration < user_prefs['min_duration']:
                    continue
                if user_prefs['max_duration'] and total_duration > user_prefs['max_duration']:
                    continue
                
                # Destination preference boost
                if user_prefs['preferred_destinations'] and package.destination_id in user_prefs['preferred_destinations']:
                    max_sim = min(1.0, max_sim + 0.2)
            
            if max_sim > 0.3:  # Similarity threshold
                reason = self._generate_reason(max_sim, booked_packages[0].title)
                recommendations.append((package, max_sim, reason))
        
        # Sort by similarity score
        recommendations.sort(key=lambda x: x[1], reverse=True)
        return recommendations[:limit]
    
    def get_similar_packages(self, package_id: int, db, limit: int = 10) -> List[Tuple[Package, float]]:
        """Get packages similar to a given package"""
        target_package = db.query(Package).filter(Package.id == package_id).first()
        if not target_package:
            return []
        
        all_packages = db.query(Package).filter(
            Package.status == 'published',
            Package.deleted_at.is_(None),
            Package.id != package_id
        ).all()
        
        similarities = []
        for package in all_packages:
            sim = self.calculate_similarity(target_package, package)
            if sim > 0.3:
                similarities.append((package, sim))
        
        similarities.sort(key=lambda x: x[1], reverse=True)
        return similarities[:limit]
    
    def get_popular_packages(self, db, limit: int = 10) -> List[Tuple[Package, float, str]]:
        """Get popular packages as fallback"""
        popular = db.query(Package).filter(
            Package.status == 'published',
            Package.deleted_at.is_(None)
        ).order_by(
            (Package.bookings_count * 2 + Package.views_count).desc()
        ).limit(limit).all()
        
        return [(pkg, 0.8, "Popular choice among travelers") for pkg in popular]
    
    def _generate_reason(self, similarity: float, reference_title: str) -> str:
        """Generate explanation for recommendation"""
        if similarity > 0.8:
            return f"Very similar to '{reference_title}' which you booked"
        elif similarity > 0.6:
            return f"Similar to '{reference_title}' which you liked"
        else:
            return f"Based on your interest in '{reference_title}'"


class CollaborativeFiltering:
    """Collaborative filtering using user-item interactions"""
    
    def find_similar_users(self, user_id: int, db, limit: int = 20) -> List[Tuple[int, float]]:
        """Find users with similar booking patterns"""
        # Get user's booked packages
        user_bookings = db.query(Booking.package_id).filter(
            Booking.user_id == user_id,
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        user_package_ids = set([b[0] for b in user_bookings])
        
        if not user_package_ids:
            return []
        
        # Get all other users who booked similar packages
        similar_users = db.query(
            Booking.user_id,
            Booking.package_id
        ).filter(
            Booking.user_id != user_id,
            Booking.package_id.in_(user_package_ids),
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        
        # Calculate similarity scores
        user_similarities = {}
        for other_user_id, package_id in similar_users:
            if other_user_id not in user_similarities:
                user_similarities[other_user_id] = {'common': 0, 'total': 0}
            user_similarities[other_user_id]['common'] += 1
            user_similarities[other_user_id]['total'] += 1
        
        # Get total bookings for each user
        all_other_bookings = db.query(
            Booking.user_id,
            Booking.package_id
        ).filter(
            Booking.user_id.in_(list(user_similarities.keys())),
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        
        for user_id_, package_id in all_other_bookings:
            if user_id_ in user_similarities:
                user_similarities[user_id_]['total'] += 1
        
        # Calculate Jaccard similarity
        similarities = []
        for other_user_id, counts in user_similarities.items():
            if counts['total'] > 0:
                jaccard = counts['common'] / counts['total']
                similarities.append((other_user_id, jaccard))
        
        similarities.sort(key=lambda x: x[1], reverse=True)
        return similarities[:limit]
    
    def recommend_for_user(self, user_id: int, db, limit: int = 10) -> List[Tuple[Package, float, str]]:
        """Generate collaborative filtering recommendations"""
        # Find similar users
        similar_users = self.find_similar_users(user_id, db)
        if not similar_users:
            return []
        
        # Get packages user has already booked
        user_booked_ids = set([
            b[0] for b in db.query(Booking.package_id).filter(
                Booking.user_id == user_id,
                Booking.status.in_(['confirmed', 'completed'])
            ).all()
        ])
        
        # Get packages booked by similar users
        package_scores = {}
        for similar_user_id, similarity in similar_users:
            similar_user_bookings = db.query(Booking.package_id).filter(
                Booking.user_id == similar_user_id,
                Booking.status.in_(['confirmed', 'completed'])
            ).all()
            
            for package_id in similar_user_bookings:
                package_id = package_id[0]
                if package_id not in user_booked_ids:
                    if package_id not in package_scores:
                        package_scores[package_id] = 0
                    package_scores[package_id] += similarity
        
        # Get package details
        recommendations = []
        for package_id, score in package_scores.items():
            package = db.query(Package).filter(Package.id == package_id).first()
            if package and package.status == 'published':
                # Normalize score
                normalized_score = min(1.0, score / max(package_scores.values()))
                reason = f"Users with similar tastes also booked this"
                recommendations.append((package, normalized_score, reason))
        
        recommendations.sort(key=lambda x: x[1], reverse=True)
        return recommendations[:limit]
    
    def get_item_based_recommendations(self, package_id: int, db, limit: int = 10) -> List[Tuple[Package, float]]:
        """Item-based: Users who booked X also booked Y"""
        # Get users who booked this package
        package_bookers = db.query(Booking.user_id).filter(
            Booking.package_id == package_id,
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        booker_ids = [b[0] for b in package_bookers]
        
        if not booker_ids:
            return []
        
        # Get other packages these users booked
        other_packages = db.query(
            Booking.package_id,
            Booking.package_id
        ).filter(
            Booking.user_id.in_(booker_ids),
            Booking.package_id != package_id,
            Booking.status.in_(['confirmed', 'completed'])
        ).all()
        
        # Count co-bookings
        package_counts = {}
        for pkg_id in other_packages:
            pkg_id = pkg_id[0]
            if pkg_id not in package_counts:
                package_counts[pkg_id] = 0
            package_counts[pkg_id] += 1
        
        # Get package details
        recommendations = []
        for pkg_id, count in package_counts.items():
            package = db.query(Package).filter(Package.id == pkg_id).first()
            if package and package.status == 'published':
                score = min(1.0, count / len(booker_ids))
                recommendations.append((package, score))
        
        recommendations.sort(key=lambda x: x[1], reverse=True)
        return recommendations[:limit]


class OpenAIEnhancer:
    """OpenAI GPT for natural language understanding and explanations"""
    
    def __init__(self):
        self.client = openai.OpenAI(api_key=os.getenv("OPENAI_API_KEY"))
        self.model = os.getenv("OPENAI_MODEL", "gpt-4-turbo-preview")
    
    def generate_explanation(self, user_context: Dict, package: Package, algorithm: str) -> str:
        """Generate personalized explanation using GPT"""
        try:
            prompt = f"""
            Generate a brief, friendly recommendation explanation for a travel package.
            
            User context:
            - Previous bookings: {user_context.get('previous_bookings', 'None')}
            - Travel style: {user_context.get('travel_style', 'Not specified')}
            - Group type: {user_context.get('group_type', 'Not specified')}
            
            Package details:
            - Title: {package.title}
            - Destination: {package.destination_id}
            - Price: ${package.price}
            - Duration: {package.duration_days} days, {package.duration_nights} nights
            - Highlights: {package.highlights or 'Not specified'}
            
            Algorithm used: {algorithm}
            
            Generate a 1-2 sentence explanation why this package is recommended.
            Be personal and specific. Start with "Because" or "Since".
            """
            
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": "You are a helpful travel recommendation assistant."},
                    {"role": "user", "content": prompt}
                ],
                max_tokens=100,
                temperature=0.7
            )
            
            return response.choices[0].message.content.strip()
        except Exception as e:
            logger.error(f"OpenAI API error: {e}")
            return "Based on your travel preferences"
    
    def understand_preferences(self, natural_language: str) -> Dict:
        """Extract structured preferences from natural language"""
        try:
            prompt = f"""
            Extract travel preferences from this natural language description.
            Return as JSON with these fields:
            - preferred_destinations: list of destination names or empty array
            - preferred_activities: list of activity types (beach, adventure, cultural, etc.)
            - travel_style: one of [adventure, relaxation, cultural, luxury, budget]
            - group_type: one of [solo, couple, family, group]
            - min_price: number or null
            - max_price: number or null
            
            User input: {natural_language}
            
            Return only valid JSON.
            """
            
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": "You are a travel preference extraction assistant. Return only valid JSON."},
                    {"role": "user", "content": prompt}
                ],
                max_tokens=200,
                temperature=0.3
            )
            
            import json
            return json.loads(response.choices[0].message.content)
        except Exception as e:
            logger.error(f"OpenAI preference extraction error: {e}")
            return {}
    
    def generate_email_digest(self, user_id: int, recommendations: List[Tuple], db) -> str:
        """Generate personalized email content"""
        try:
            user = db.query(User).filter(User.id == user_id).first()
            if not user:
                return ""
            
            packages_info = "\n".join([
                f"- {pkg.title} (${pkg.price}) - {reason}"
                for pkg, score, reason in recommendations[:5]
            ])
            
            prompt = f"""
            Generate a friendly, personalized email digest for travel recommendations.
            
            User name: {user.name or 'Traveler'}
            
            Recommended packages:
            {packages_info}
            
            Generate a warm, engaging email that:
            1. Greets the user personally
            2. Briefly mentions why these were recommended
            3. Encourages them to explore
            4. Has a clear call-to-action
            
            Keep it under 200 words.
            """
            
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": "You are a travel email marketing assistant."},
                    {"role": "user", "content": prompt}
                ],
                max_tokens=300,
                temperature=0.8
            )
            
            return response.choices[0].message.content.strip()
        except Exception as e:
            logger.error(f"OpenAI email generation error: {e}")
            return "Check out these personalized recommendations for your next trip!"


class HybridRecommender:
    """Hybrid recommendation system combining all algorithms"""
    
    def __init__(self):
        self.content_based = ContentBasedFiltering()
        self.collaborative = CollaborativeFiltering()
        self.openai = OpenAIEnhancer()
    
    def recommend(self, user_id: int, db, algorithm: str = 'hybrid', limit: int = 10) -> List[Dict]:
        """Generate recommendations using specified algorithm"""
        start_time = datetime.now()
        
        recommendations = []
        
        if algorithm in ['content_based', 'hybrid']:
            content_recs = self.content_based.recommend_for_user(user_id, db, limit * 2)
            for pkg, score, reason in content_recs:
                recommendations.append({
                    'package_id': pkg.id,
                    'package': pkg,
                    'score': score * 0.4,  # Weight for content-based
                    'algorithm': 'content_based',
                    'reason': reason
                })
        
        if algorithm in ['collaborative', 'hybrid']:
            collab_recs = self.collaborative.recommend_for_user(user_id, db, limit * 2)
            for pkg, score, reason in collab_recs:
                recommendations.append({
                    'package_id': pkg.id,
                    'package': pkg,
                    'score': score * 0.4,  # Weight for collaborative
                    'algorithm': 'collaborative',
                    'reason': reason
                })
        
        if algorithm == 'hybrid':
            # Add trending boost
            trending = self.content_based.get_popular_packages(db, limit)
            for pkg, score, reason in trending:
                recommendations.append({
                    'package_id': pkg.id,
                    'package': pkg,
                    'score': score * 0.2,  # Weight for trending
                    'algorithm': 'trending',
                    'reason': reason
                })
        
        # Aggregate scores by package
        package_scores = {}
        for rec in recommendations:
            pkg_id = rec['package_id']
            if pkg_id not in package_scores:
                package_scores[pkg_id] = {
                    'package': rec['package'],
                    'score': 0,
                    'algorithms': [],
                    'reasons': []
                }
            package_scores[pkg_id]['score'] += rec['score']
            package_scores[pkg_id]['algorithms'].append(rec['algorithm'])
            package_scores[pkg_id]['reasons'].append(rec['reason'])
        
        # Convert to list and sort
        final_recommendations = []
        for pkg_id, data in package_scores.items():
            final_recommendations.append({
                'package_id': pkg_id,
                'package': data['package'],
                'score': min(1.0, data['score']),
                'algorithms': data['algorithms'],
                'reason': data['reasons'][0] if data['reasons'] else "Recommended for you"
            })
        
        final_recommendations.sort(key=lambda x: x['score'], reverse=True)
        final_recommendations = final_recommendations[:limit]
        
        # Enhance with OpenAI if available
        if os.getenv("OPENAI_API_KEY"):
            user = db.query(User).filter(User.id == user_id).first()
            user_context = {
                'previous_bookings': len(self.content_based.get_user_booked_packages(user_id, db)),
                'travel_style': user.preferences.get('travel_style') if user and user.preferences else None,
                'group_type': user.preferences.get('group_type') if user and user.preferences else None,
            }
            
            for rec in final_recommendations[:3]:  # Enhance top 3
                rec['reason'] = self.openai.generate_explanation(
                    user_context,
                    rec['package'],
                    algorithm
                )
        
        generation_time = (datetime.now() - start_time).total_seconds() * 1000
        logger.info(f"Generated {len(final_recommendations)} recommendations in {generation_time:.2f}ms")
        
        return final_recommendations
    
    def get_similar_packages(self, package_id: int, db, limit: int = 10) -> List[Dict]:
        """Get similar packages using multiple methods"""
        content_similar = self.content_based.get_similar_packages(package_id, db, limit)
        collab_similar = self.collaborative.get_item_based_recommendations(package_id, db, limit)
        
        # Combine and deduplicate
        package_scores = {}
        for pkg, score in content_similar:
            package_scores[pkg.id] = {
                'package': pkg,
                'score': score * 0.6,
                'method': 'content_based'
            }
        
        for pkg, score in collab_similar:
            if pkg.id in package_scores:
                package_scores[pkg.id]['score'] += score * 0.4
                package_scores[pkg.id]['method'] = 'hybrid'
            else:
                package_scores[pkg.id] = {
                    'package': pkg,
                    'score': score * 0.4,
                    'method': 'collaborative'
                }
        
        # Sort and return
        results = [
            {
                'package_id': pkg_id,
                'package': data['package'],
                'score': data['score'],
                'method': data['method']
            }
            for pkg_id, data in package_scores.items()
        ]
        
        results.sort(key=lambda x: x['score'], reverse=True)
        return results[:limit]
