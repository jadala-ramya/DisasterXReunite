// Live Search Functionality
class LiveSearch {
    constructor() {
        this.searchInput = document.getElementById('liveSearch');
        this.resultsContainer = document.getElementById('searchResults');
        this.debounceTimer = null;
        
        if (this.searchInput) {
            this.init();
        }
    }
    
    init() {
        this.searchInput.addEventListener('input', (e) => {
            clearTimeout(this.debounceTimer);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                this.resultsContainer.innerHTML = '';
                return;
            }
            
            this.debounceTimer = setTimeout(() => {
                this.performSearch(query);
            }, 300);
        });
    }
    
    async performSearch(query) {
        try {
            const response = await fetch(`api/search.php?q=${encodeURIComponent(query)}`);
            const data = await response.json();
            this.displayResults(data);
        } catch (error) {
            console.error('Search failed:', error);
        }
    }
    
    displayResults(results) {
        this.resultsContainer.innerHTML = '';
        
        if (results.length === 0) {
            this.resultsContainer.innerHTML = '<p class="no-results">No matches found</p>';
            return;
        }
        
        results.forEach(person => {
            const card = this.createResultCard(person);
            this.resultsContainer.appendChild(card);
        });
    }
    
    createResultCard(person) {
        const div = document.createElement('div');
        div.className = 'search-result-card';
        div.innerHTML = `
            <img src="assets/uploads/${person.photo || 'default.jpg'}" alt="${person.full_name}">
            <div class="info">
                <h4>${person.full_name}</h4>
                <p>${person.age} years, ${person.gender}</p>
                <p>Last seen: ${person.last_seen_location}</p>
                <span class="badge ${person.status}">${person.status}</span>
            </div>
        `;
        return div;
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    new LiveSearch();
});