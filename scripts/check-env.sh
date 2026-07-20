#!/bin/bash

# Color definitions
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[0;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Checking environment variables...${NC}"

# Check if .env file exists
if [ ! -f .env ]; then
    echo -e "${RED}Error: .env file is missing!${NC}"
    echo -e "Please run: cp .env.example .env and configure your variables."
    exit 1
fi

# Define list of required variables
required_vars=(
    "APP_KEY"
    "DB_HOST"
    "DB_DATABASE"
    "DB_USERNAME"
    "DB_PASSWORD"
    "OPENAI_API_KEY"
    "GOOGLE_MAPS_API_KEY"
)

missing_vars=()
placeholder_vars=()

# Load .env file variables and strip comments/empty lines
while IFS= read -r line || [ -n "$line" ]; do
    # Skip comments and empty lines
    [[ "$line" =~ ^#.*$ ]] && continue
    [[ -z "$line" ]] && continue
    
    # Extract variable name and value
    if [[ "$line" =~ ^([^=]+)=(.*)$ ]]; then
        var_name="${BASH_REMATCH[1]}"
        var_value="${BASH_REMATCH[2]}"
        
        # Strip surrounding quotes if present
        var_value="${var_value#\"}"
        var_value="${var_value%\"}"
        var_value="${var_value#\'}"
        var_value="${var_value%\'}"
        
        # Dynamically assign to ENV_* local bash namespace
        declare "ENV_$var_name=$var_value"
    fi
done < .env

# Verify variables
for var in "${required_vars[@]}"; do
    # Read dynamic variable
    var_ref="ENV_$var"
    val="${!var_ref}"
    
    # Check if empty
    if [ -z "$val" ]; then
        missing_vars+=("$var")
        continue
    fi
    
    # Check if contains default placeholder values
    if [[ "$val" == *"your-"* || "$val" == *"sk-your-"* || "$val" == *"pk_test_your-"* || "$val" == "sk-..." || "$val" == "pk_test_..." || "$val" == "sk_test_..." || "$val" == "sk-your-openai-key-here" ]]; then
        placeholder_vars+=("$var")
    fi
done

# Output validation results
if [ ${#missing_vars[@]} -ne 0 ] || [ ${#placeholder_vars[@]} -ne 0 ]; then
    if [ ${#missing_vars[@]} -ne 0 ]; then
        echo -e "${RED}Error: The following required environment variables are missing:${NC}"
        for var in "${missing_vars[@]}"; do
            echo -e "  - $var"
        done
    fi
    
    if [ ${#placeholder_vars[@]} -ne 0 ]; then
        echo -e "${RED}Error: The following variables are still set to default placeholder values:${NC}"
        for var in "${placeholder_vars[@]}"; do
            echo -e "  - $var"
        done
    fi
    
    echo -e "${YELLOW}Please edit your .env file and set valid values before starting the application.${NC}"
    exit 1
fi

echo -e "${GREEN}Success: All required environment variables are set and validated!${NC}"
exit 0
