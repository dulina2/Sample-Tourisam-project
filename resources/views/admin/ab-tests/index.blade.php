@extends('layouts.admin')

@section('title', 'A/B Tests')

@section('content')
<div class="mb-6">
    <div class="flex items-center justify-between">
        <h1 class="text-3xl font-bold text-gray-800">A/B Tests</h1>
        <button onclick="openCreateModal()" 
                class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
            <i class="fas fa-plus mr-2"></i>New Experiment
        </button>
    </div>
</div>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b">
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Name</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Status</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Variants</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Sample Size</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Significance</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Winner</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Created</th>
                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody id="experiments-table">
                    <!-- Loaded via JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div id="experiment-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b">
            <h2 class="text-xl font-bold text-gray-800" id="modal-title">Create A/B Test Experiment</h2>
        </div>
        <form id="experiment-form" class="p-6">
            <input type="hidden" id="experiment-id">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Experiment Name</label>
                <input type="text" 
                       id="experiment-name"
                       required
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea id="experiment-description"
                          rows="3"
                          class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Sample Size</label>
                <input type="number" 
                       id="experiment-sample-size"
                       min="1"
                       class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Variants</label>
                <div id="variants-container">
                    <!-- Variants will be added here -->
                </div>
                <button type="button" 
                        onclick="addVariant()"
                        class="mt-2 text-blue-600 hover:text-blue-700 text-sm font-medium">
                    <i class="fas fa-plus mr-1"></i>Add Variant
                </button>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" 
                        onclick="closeModal()"
                        class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                    Save Experiment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Results Modal -->
<div id="results-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-800">Experiment Results</h2>
            <button onclick="closeResultsModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-6" id="results-content">
            <!-- Results loaded via JavaScript -->
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let experiments = [];
let variantCount = 0;

async function loadExperiments() {
    try {
        const response = await fetch('/api/admin/ab-tests', {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        experiments = await response.json();
        renderExperiments();
    } catch (error) {
        console.error('Failed to load experiments:', error);
    }
}

function renderExperiments() {
    const tbody = document.getElementById('experiments-table');
    tbody.innerHTML = experiments.map(exp => `
        <tr class="border-b hover:bg-gray-50">
            <td class="py-3 px-4">
                <div class="font-medium text-gray-800">${exp.name}</div>
                <div class="text-sm text-gray-500">${exp.description || ''}</div>
            </td>
            <td class="py-3 px-4">
                <span class="px-2 py-1 rounded-full text-xs font-medium ${getStatusClass(exp.status)}">
                    ${exp.status.charAt(0).toUpperCase() + exp.status.slice(1)}
                </span>
            </td>
            <td class="py-3 px-4">${exp.variants ? exp.variants.length : 0}</td>
            <td class="py-3 px-4">${exp.sample_size || 'N/A'}</td>
            <td class="py-3 px-4">${exp.statistical_significance ? (exp.statistical_significance * 100).toFixed(1) + '%' : 'N/A'}</td>
            <td class="py-3 px-4">${exp.winning_variant || '-'}</td>
            <td class="py-3 px-4 text-sm text-gray-500">${new Date(exp.created_at).toLocaleDateString()}</td>
            <td class="py-3 px-4">
                <div class="flex space-x-2">
                    <button onclick="viewResults(${exp.id})" 
                            class="text-blue-600 hover:text-blue-700"
                            title="View Results">
                        <i class="fas fa-chart-bar"></i>
                    </button>
                    ${exp.status === 'draft' ? `
                        <button onclick="editExperiment(${exp.id})" 
                                class="text-green-600 hover:text-green-700"
                                title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="startExperiment(${exp.id})" 
                                class="text-yellow-600 hover:text-yellow-700"
                                title="Start">
                            <i class="fas fa-play"></i>
                        </button>
                    ` : ''}
                    ${exp.status === 'running' ? `
                        <button onclick="pauseExperiment(${exp.id})" 
                                class="text-orange-600 hover:text-orange-700"
                                title="Pause">
                            <i class="fas fa-pause"></i>
                        </button>
                        <button onclick="completeExperiment(${exp.id})" 
                                class="text-green-600 hover:text-green-700"
                                title="Complete">
                            <i class="fas fa-check"></i>
                        </button>
                    ` : ''}
                    ${exp.status === 'paused' ? `
                        <button onclick="startExperiment(${exp.id})" 
                                class="text-green-600 hover:text-green-700"
                                title="Resume">
                            <i class="fas fa-play"></i>
                        </button>
                        <button onclick="completeExperiment(${exp.id})" 
                                class="text-green-600 hover:text-green-700"
                                title="Complete">
                            <i class="fas fa-check"></i>
                        </button>
                    ` : ''}
                    ${exp.status !== 'running' ? `
                        <button onclick="deleteExperiment(${exp.id})" 
                                class="text-red-600 hover:text-red-700"
                                title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    ` : ''}
                </div>
            </td>
        </tr>
    `).join('');
}

function getStatusClass(status) {
    switch(status) {
        case 'running': return 'bg-green-100 text-green-700';
        case 'completed': return 'bg-blue-100 text-blue-700';
        case 'paused': return 'bg-yellow-100 text-yellow-700';
        default: return 'bg-gray-100 text-gray-700';
    }
}

function openCreateModal() {
    document.getElementById('modal-title').textContent = 'Create A/B Test Experiment';
    document.getElementById('experiment-form').reset();
    document.getElementById('experiment-id').value = '';
    document.getElementById('variants-container').innerHTML = '';
    variantCount = 0;
    addVariant();
    addVariant();
    document.getElementById('experiment-modal').classList.remove('hidden');
    document.getElementById('experiment-modal').classList.add('flex');
}

function closeModal() {
    document.getElementById('experiment-modal').classList.add('hidden');
    document.getElementById('experiment-modal').classList.remove('flex');
}

function addVariant() {
    variantCount++;
    const container = document.getElementById('variants-container');
    const variantHtml = `
        <div class="variant-item bg-gray-50 rounded-lg p-4 mb-3" data-variant-id="${variantCount}">
            <div class="flex items-center justify-between mb-3">
                <h4 class="font-medium text-gray-700">Variant ${variantCount}</h4>
                <button type="button" onclick="removeVariant(${variantCount})" class="text-red-600 hover:text-red-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                    <input type="text" 
                           name="variant_name_${variantCount}"
                           required
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Traffic %</label>
                    <input type="number" 
                           name="variant_traffic_${variantCount}"
                           required
                           min="1"
                           max="100"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
            <div class="mt-3">
                <label class="block text-sm font-medium text-gray-700 mb-1">Algorithm Config (JSON)</label>
                <textarea name="variant_config_${variantCount}"
                          rows="2"
                          class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"
                          placeholder='{"algorithm": "hybrid", "weights": {...}}'></textarea>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', variantHtml);
}

function removeVariant(id) {
    const variant = document.querySelector(`[data-variant-id="${id}"]`);
    if (variant && document.querySelectorAll('.variant-item').length > 2) {
        variant.remove();
    }
}

document.getElementById('experiment-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const variants = [];
    document.querySelectorAll('.variant-item').forEach(item => {
        const id = item.dataset.variantId;
        variants.push({
            name: document.querySelector(`[name="variant_name_${id}"]`).value,
            traffic_percentage: parseInt(document.querySelector(`[name="variant_traffic_${id}"]`).value),
            algorithm_config: document.querySelector(`[name="variant_config_${id}"]`).value ? 
                JSON.parse(document.querySelector(`[name="variant_config_${id}"]`).value) : null
        });
    });
    
    const data = {
        name: document.getElementById('experiment-name').value,
        description: document.getElementById('experiment-description').value,
        sample_size: parseInt(document.getElementById('experiment-sample-size').value) || null,
        variants: variants
    };
    
    const experimentId = document.getElementById('experiment-id').value;
    const url = experimentId ? `/api/admin/ab-tests/${experimentId}` : '/api/admin/ab-tests';
    const method = experimentId ? 'PUT' : 'POST';
    
    try {
        const response = await fetch(url, {
            method,
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        if (response.ok) {
            closeModal();
            loadExperiments();
        } else {
            alert('Failed to save experiment');
        }
    } catch (error) {
        console.error('Error saving experiment:', error);
        alert('Failed to save experiment');
    }
});

async function startExperiment(id) {
    if (!confirm('Are you sure you want to start this experiment?')) return;
    
    try {
        const response = await fetch(`/api/admin/ab-tests/${id}/start`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        
        if (response.ok) {
            loadExperiments();
        }
    } catch (error) {
        console.error('Error starting experiment:', error);
    }
}

async function pauseExperiment(id) {
    if (!confirm('Are you sure you want to pause this experiment?')) return;
    
    try {
        const response = await fetch(`/api/admin/ab-tests/${id}/pause`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        
        if (response.ok) {
            loadExperiments();
        }
    } catch (error) {
        console.error('Error pausing experiment:', error);
    }
}

async function completeExperiment(id) {
    if (!confirm('Are you sure you want to complete this experiment?')) return;
    
    try {
        const response = await fetch(`/api/admin/ab-tests/${id}/complete`, {
            method: 'POST',
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        
        if (response.ok) {
            loadExperiments();
        }
    } catch (error) {
        console.error('Error completing experiment:', error);
    }
}

async function deleteExperiment(id) {
    if (!confirm('Are you sure you want to delete this experiment?')) return;
    
    try {
        const response = await fetch(`/api/admin/ab-tests/${id}`, {
            method: 'DELETE',
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        
        if (response.ok) {
            loadExperiments();
        }
    } catch (error) {
        console.error('Error deleting experiment:', error);
    }
}

async function viewResults(id) {
    try {
        const response = await fetch(`/api/admin/ab-tests/${id}/results`, {
            headers: {
                'Authorization': 'Bearer ' + localStorage.getItem('token'),
                'Accept': 'application/json'
            }
        });
        const data = await response.json();
        
        document.getElementById('results-content').innerHTML = renderResults(data);
        document.getElementById('results-modal').classList.remove('hidden');
        document.getElementById('results-modal').classList.add('flex');
    } catch (error) {
        console.error('Error loading results:', error);
    }
}

function renderResults(data) {
    return `
        <div class="mb-6">
            <h3 class="font-bold text-gray-800 mb-2">${data.experiment.name}</h3>
            <div class="grid grid-cols-4 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">Status:</span>
                    <span class="font-medium">${data.experiment.status}</span>
                </div>
                <div>
                    <span class="text-gray-500">Assignments:</span>
                    <span class="font-medium">${data.experiment.total_assignments}</span>
                </div>
                <div>
                    <span class="text-gray-500">Significance:</span>
                    <span class="font-medium">${data.experiment.statistical_significance ? (data.experiment.statistical_significance * 100).toFixed(1) + '%' : 'N/A'}</span>
                </div>
                <div>
                    <span class="text-gray-500">Winner:</span>
                    <span class="font-medium text-green-600">${data.experiment.winning_variant || 'Pending'}</span>
                </div>
            </div>
        </div>
        
        <h4 class="font-bold text-gray-800 mb-4">Variant Performance</h4>
        <div class="space-y-4">
            ${data.variants.map(variant => `
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="font-medium text-gray-800">${variant.name}</h5>
                        <span class="text-sm text-gray-500">${variant.traffic_percentage}% traffic</span>
                    </div>
                    <div class="grid grid-cols-5 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500 block">Impressions</span>
                            <span class="font-medium">${variant.impressions}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Clicks</span>
                            <span class="font-medium">${variant.clicks}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Conversions</span>
                            <span class="font-medium">${variant.conversions}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Click Rate</span>
                            <span class="font-medium">${variant.click_rate ? (variant.click_rate * 100).toFixed(2) + '%' : '0%'}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 block">Conversion Rate</span>
                            <span class="font-medium">${variant.conversion_rate ? (variant.conversion_rate * 100).toFixed(2) + '%' : '0%'}</span>
                        </div>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

function closeResultsModal() {
    document.getElementById('results-modal').classList.add('hidden');
    document.getElementById('results-modal').classList.remove('flex');
}

// Load experiments on page load
loadExperiments();
</script>
@endpush
