// Mobile nav toggle & General UI Logic
document.addEventListener('DOMContentLoaded', function () {
    var navToggle = document.getElementById('navToggle');
    var navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('open');
            var icon = navToggle.querySelector('i');
            if (icon) {
                icon.className = navMenu.classList.contains('open') ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
            }
        });
    }

    // Close nav on outside click
    document.addEventListener('click', function (e) {
        if (navMenu && navMenu.classList.contains('open')) {
            if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('open');
                var icon = navToggle.querySelector('i');
                if (icon) icon.className = 'fa-solid fa-bars';
            }
        }
    });

    // Auto-dismiss flash messages
    var flash = document.getElementById('flashMsg');
    if (flash) {
        setTimeout(function () {
            flash.style.transition = 'opacity 0.4s ease';
            flash.style.opacity = '0';
            setTimeout(function () { flash.remove(); }, 400);
        }, 5000);
    }

    // Image upload preview
    var imageInput = document.getElementById('images');
    var previewContainer = document.getElementById('imagePreview');
    if (imageInput && previewContainer) {
        imageInput.addEventListener('change', function () {
            previewContainer.innerHTML = '';
            var files = Array.from(imageInput.files);
            var maxImages = parseInt(imageInput.dataset.max || 6);
            if (files.length > maxImages) {
                alert('En fazla ' + maxImages + ' resim yükleyebilirsiniz.');
                files = files.slice(0, maxImages);
            }
            files.forEach(function (file, index) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var item = document.createElement('div');
                    item.className = 'image-preview-item';
                    item.innerHTML = '<img src="' + e.target.result + '" alt="preview">' +
                        '<button type="button" class="remove-btn" data-index="' + index + '"><i class="fa-solid fa-xmark"></i></button>';
                    item.querySelector('.remove-btn').addEventListener('click', function () {
                        item.remove();
                    });
                    previewContainer.appendChild(item);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // Gallery image switching on detail page
    var thumbs = document.querySelectorAll('.detail-thumb');
    var mainImage = document.getElementById('mainImage');
    if (thumbs.length && mainImage) {
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                var src = thumb.getAttribute('data-src');
                mainImage.src = src;
                thumbs.forEach(function (t) { t.classList.remove('active'); });
                thumb.classList.add('active');
            });
        });
    }

    // Delete confirmation
    document.querySelectorAll('.confirm-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('Bu işlemi onaylıyor musunuz? Bu işlem geri alınamaz.')) {
                e.preventDefault();
            }
        });
    });

    // -----------------------------------------------------------------
    // Phase 1 & 3: AJAX İlan Filtreleme + Kart Üzeri Favori Butonu
    // -----------------------------------------------------------------
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        const queryInput = document.getElementById('filterQuery');
        const categorySelect = document.getElementById('filterCategory');
        const citySelect = document.getElementById('filterCity');
        const statusSelect = document.getElementById('filterStatus');
        const listingContainer = document.getElementById('listingContainer');
        const listingCount = document.getElementById('listingCount');
        const btnReset = document.getElementById('btnResetFilters');

        let debounceTimer;

        function fetchListings() {
            const params = new URLSearchParams({
                q: queryInput.value,
                category: categorySelect.value,
                city: citySelect.value,
                status: statusSelect.value
            });

            listingContainer.style.opacity = '0.5';

            fetch(`api/listings.php?${params.toString()}`)
                .then(response => response.json())
                .then(res => {
                    listingContainer.style.opacity = '1';
                    if (!res.success) {
                        listingContainer.innerHTML = `<div class="empty-state"><h3>Hata oluştu</h3></div>`;
                        return;
                    }

                    listingCount.textContent = `${res.count} ilan bulundu`;

                    if (res.count === 0) {
                        listingContainer.innerHTML = `
                            <div class="empty-state">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <h3>İlan bulunamadı</h3>
                                <p>Arama kriterlerinize uygun ilan bulunmuyor. Filtreleri değiştirmeyi deneyin.</p>
                            </div>`;
                        return;
                    }

                    let html = '<div class="listing-grid">';
                    res.data.forEach(item => {
                        const imageHTML = item.image 
                            ? `<img src="${item.image}" alt="${item.title}">`
                            : `<div class="listing-image-placeholder"><i class="fa-solid ${item.category_icon}"></i></div>`;

                        const featuredBadge = item.is_featured 
                            ? `<span class="listing-badge badge-featured"><i class="fa-solid fa-star"></i></span>` 
                            : '';

                        const ageHTML = item.age_years !== null 
                            ? `<span><i class="fa-solid fa-cake-candles"></i> ${item.age_years} yaşında</span>` 
                            : '';

                        const favBtnHTML = item.can_fav
                            ? `<button type="button" class="fav-card-btn" data-listing-id="${item.id}" data-csrf="${item.csrf_token}" title="Favorilere Ekle/Çıkar" style="background:none;border:none;cursor:pointer;font-size:1.15rem;padding:4px 8px;z-index:2;">
                                   <i class="fa-${item.is_favorited ? 'solid' : 'regular'} fa-heart" style="color:${item.is_favorited ? 'var(--error, #e74c3c)' : 'var(--gray-500, #6c757d)'};"></i>
                               </button>`
                            : `<span>${item.user_name}</span>`;

                        html += `
                            <div class="listing-card" style="display:flex; flex-direction:column;">
                                <a href="${item.url}" class="listing-image" style="display:block; text-decoration:none; color:inherit;">
                                    ${imageHTML}
                                    ${featuredBadge}
                                    <span class="listing-badge badge-${item.status}">${item.status_label}</span>
                                </a>
                                <div class="listing-body" style="flex:1; display:flex; flex-direction:column;">
                                    <a href="${item.url}" style="text-decoration:none; color:inherit;">
                                        <h3>${item.title}</h3>
                                        <div class="listing-meta">
                                            <span><i class="fa-solid ${item.category_icon}"></i> ${item.category_name}</span>
                                            <span><i class="fa-solid fa-location-dot"></i> ${item.city_name}</span>
                                            ${ageHTML}
                                        </div>
                                        <p class="listing-desc">${item.description}</p>
                                    </a>
                                    <div class="listing-footer" style="margin-top:auto; display:flex; justify-content:space-between; align-items:center;">
                                        <span class="listing-date">${item.created_at_human}</span>
                                        ${favBtnHTML}
                                    </div>
                                </div>
                            </div>`;
                    });
                    html += '</div>';

                    listingContainer.innerHTML = html;
                })
                .catch(err => {
                    listingContainer.style.opacity = '1';
                    console.error('AJAX Error:', err);
                });
        }

        queryInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(fetchListings, 300);
        });

        categorySelect.addEventListener('change', fetchListings);
        citySelect.addEventListener('change', fetchListings);
        statusSelect.addEventListener('change', fetchListings);

        btnReset.addEventListener('click', () => {
            queryInput.value = '';
            categorySelect.value = '';
            citySelect.value = '';
            statusSelect.value = 'available';
            fetchListings();
        });

        fetchListings();
    }

    // Kart üzerindeki kalp butonlarına tıklanınca ilan detayına gitmeyi engelle ve AJAX çalıştır
    document.addEventListener('click', function (e) {
        const favBtn = e.target.closest('.fav-card-btn');
        if (!favBtn) return;

        e.preventDefault();
        e.stopPropagation();

        const listingId = favBtn.dataset.listingId;
        const csrfToken = favBtn.dataset.csrf;
        const icon = favBtn.querySelector('i');

        fetch('api/favorite.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ listing_id: listingId, csrf_token: csrfToken })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert(data.error || 'İşlem başarısız.');
                return;
            }
            if (data.favorited) {
                icon.className = 'fa-solid fa-heart';
                icon.style.color = 'var(--error, #e74c3c)';
            } else {
                icon.className = 'fa-regular fa-heart';
                icon.style.color = 'var(--gray-500, #6c757d)';
            }
        })
        .catch(err => console.error('Favori kart hatası:', err));
    });

    // İlan Detay Sayfasındaki Favori Butonu
    const btnToggleFav = document.getElementById('btnToggleFav');
    if (btnToggleFav) {
        btnToggleFav.addEventListener('click', function () {
            const listingId = this.dataset.listingId;
            const csrfToken = this.dataset.csrf;
            const icon = this.querySelector('i');
            const label = this.querySelector('span');

            this.disabled = true;

            fetch('api/favorite.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ listing_id: listingId, csrf_token: csrfToken })
            })
            .then(res => res.json())
            .then(data => {
                this.disabled = false;
                if (!data.success) {
                    alert(data.error || 'Bir hata oluştu.');
                    return;
                }

                if (data.favorited) {
                    icon.className = 'fa-solid fa-heart';
                    icon.style.color = 'var(--error, #e74c3c)';
                    label.textContent = 'Favorilerden Çıkar';
                } else {
                    icon.className = 'fa-regular fa-heart';
                    icon.style.color = '';
                    label.textContent = 'Favorilere Ekle';
                }
            })
            .catch(err => {
                this.disabled = false;
                console.error('Favori AJAX hatası:', err);
            });
        });
    }
});