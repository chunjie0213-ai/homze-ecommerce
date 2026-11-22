// assets/js/live-search.js - USES EXACT WORKING CSS FROM MANUAL TEST

(function() {
    'use strict';
    
    console.log('🚀 Live search script starting...');
    
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    let searchTimeout = null;
    
    if (!searchInput) {
        console.error('❌ Search input not found!');
        return;
    }
    
    if (!searchResults) {
        console.error('❌ Search results div not found!');
        return;
    }
    
    console.log('✅ Search elements found');
    
    // 🔥 POSITION DROPDOWN DIRECTLY BELOW SEARCH BOX
    function showDropdown() {
        console.log('📦 Applying styles to dropdown...');
        
        // Get search box position dynamically
        const searchBox = searchInput.getBoundingClientRect();
        
        searchResults.style.cssText = `
            display: block !important;
            position: fixed !important;
            top: ${searchBox.bottom + 5}px !important;
            left: ${searchBox.left}px !important;
            width: ${searchBox.width}px !important;
            z-index: 99999 !important;
            background: white !important;
            border: 1px solid #e0e0e0 !important;
            border-radius: 0 0 12px 12px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2) !important;
            max-height: 400px !important;
            overflow-y: auto !important;
        `;
        console.log('✅ Dropdown styles applied');
    }
    
    function hideDropdown() {
        console.log('🔒 Hiding dropdown');
        searchResults.style.display = 'none';
        searchResults.innerHTML = '';
    }
    
    // Handle search input
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        console.log('⌨️ User typed:', query);
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            hideDropdown();
            return;
        }
        
        searchTimeout = setTimeout(() => {
            performSearch(query);
        }, 300);
    });
    
    // Perform search
    function performSearch(query) {
        console.log('🔍 Searching for:', query);
        
        searchResults.innerHTML = '<div style="padding: 30px; text-align: center; color: #666;">🔄 Searching...</div>';
        showDropdown();
        
        fetch(`/product/search_products.php?q=${encodeURIComponent(query)}`)
            .then(response => {
                console.log('📡 Got response, status:', response.status);
                if (!response.ok) {
                    throw new Error('HTTP error ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                console.log('📥 Response text (first 100 chars):', text.substring(0, 100));
                try {
                    const data = JSON.parse(text);
                    console.log('✅ Parsed JSON, found:', data.count, 'products');
                    displayResults(data);
                } catch (e) {
                    console.error('❌ JSON parse error:', e);
                    searchResults.innerHTML = '<div style="padding: 30px; text-align: center; color: #dc3545;">Error loading results</div>';
                    showDropdown();
                }
            })
            .catch(error => {
                console.error('❌ Fetch error:', error);
                searchResults.innerHTML = '<div style="padding: 30px; text-align: center; color: #dc3545;">❌ ' + error.message + '</div>';
                showDropdown();
            });
    }
    
    // Display results
    function displayResults(data) {
        console.log('🎨 Displaying results...');
        searchResults.innerHTML = '';
        
        if (!data.success || data.count === 0) {
            searchResults.innerHTML = '<div style="padding: 30px; text-align: center; color: #666;">😕 No products found</div>';
            showDropdown();
            return;
        }
        
        // Get search query for highlighting
        const searchQuery = searchInput.value.trim();
        
        // Create container
        const container = document.createElement('div');
        
        data.products.forEach((product, index) => {
            console.log(`  Adding product ${index + 1}:`, product.name);
            
            const item = document.createElement('a');
            item.href = `/product/product_details.php?id=${product.id}`;
            item.style.cssText = `
                display: flex;
                align-items: center;
                padding: 12px 15px;
                border-bottom: 1px solid #f0f0f0;
                text-decoration: none;
                color: inherit;
                transition: background 0.2s;
            `;
            
            item.onmouseover = function() {
                this.style.background = '#f0f7ff';
            };
            item.onmouseout = function() {
                this.style.background = 'transparent';
            };
            
            // HIGHLIGHT MATCHING WORDS
            const highlightedName = highlightText(product.name, searchQuery);
            
            item.innerHTML = `
                <div style="width: 60px; height: 60px; margin-right: 15px; border-radius: 8px; overflow: hidden; border: 1px solid #e0e0e0; background: #fafafa; flex-shrink: 0;">
                    <img src="${product.image}" alt="${escapeHtml(product.name)}" style="width: 100%; height: 100%; object-fit: contain;" onerror="this.src='/images/placeholder.png'">
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 600; color: #333; margin-bottom: 5px; font-size: 14px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        ${highlightedName}
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="color: #e74c3c; font-weight: bold; font-size: 15px;">${product.price_formatted}</span>
                        <span style="font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: 600; background: ${getStockColor(product.stock_class).bg}; color: ${getStockColor(product.stock_class).text};">
                            ${product.stock_status}
                        </span>
                    </div>
                </div>
            `;
            
            container.appendChild(item);
        });
        
        searchResults.appendChild(container);
        showDropdown();
        console.log('✅ Results displayed');
    }
    
    // 🎨 HIGHLIGHT MATCHING TEXT
    function highlightText(text, query) {
        if (!query) return escapeHtml(text);
        
        // Escape HTML first
        let result = escapeHtml(text);
        
        // Split query into words
        const words = query.trim().split(/\s+/);
        
        // Highlight each word
        words.forEach(word => {
            if (word.length < 2) return; // Skip very short words
            
            // Case-insensitive search and highlight
            const regex = new RegExp(`(${escapeRegex(word)})`, 'gi');
            result = result.replace(regex, '<mark style="background-color: #fff59d; padding: 2px 4px; border-radius: 3px; font-weight: 700; color: #000;">$1</mark>');
        });
        
        return result;
    }
    
    // Escape special regex characters
    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }
    
    // Get stock colors
    function getStockColor(stockClass) {
        const colors = {
            'in-stock': { bg: '#d4edda', text: '#155724' },
            'low-stock': { bg: '#fff3cd', text: '#856404' },
            'out-of-stock': { bg: '#f8d7da', text: '#721c24' }
        };
        return colors[stockClass] || { bg: '#f0f0f0', text: '#666' };
    }
    
    // Escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Close on outside click
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            hideDropdown();
        }
    });
    
    // Close on ESC
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideDropdown();
        }
    });
    
    console.log('✅ Live search fully initialized');
    
})();