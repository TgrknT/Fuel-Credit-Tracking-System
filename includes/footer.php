    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light text-center py-3 mt-5 sticky-footer">
        <div class="container">
            <p class="mb-0">
                <i class="fas fa-gas-pump me-2"></i>
                Veresiye Takip Sistemi &copy; <?php echo date('Y'); ?> 
                - Tüm hakları saklıdır.
            </p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Otomatik alert kapatma
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Form doğrulama
        function validateForm(formId) {
            const form = document.getElementById(formId);
            if (form.checkValidity() === false) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }

        // Fotoğraf önizleme
        function previewImage(input, previewId) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById(previewId).src = e.target.result;
                    document.getElementById(previewId).style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        }

        // AJAX form gönderimi
        function submitFormAjax(formId, successCallback) {
            const form = document.getElementById(formId);
            const formData = new FormData(form);
            
            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (successCallback) successCallback(data);
                } else {
                    alert('Hata: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu!');
            });
        }

        // Tarih formatı
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('tr-TR', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        // Para formatı
        function formatCurrency(amount) {
            return new Intl.NumberFormat('tr-TR', {
                style: 'currency',
                currency: 'TRY'
            }).format(amount);
        }

        // Global modal backdrop temizleme
        document.addEventListener('DOMContentLoaded', function() {
            // Mobil cihaz kontrolü
            function isMobile() {
                return window.innerWidth <= 768 || /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            }
            
            // Tüm modal'lar için backdrop temizleme
            document.querySelectorAll('.modal').forEach(function(modal) {
                // Modal açıldığında
                modal.addEventListener('show.bs.modal', function() {
                    if (isMobile()) {
                        // Mevcut backdrop'ları temizle
                        const existingBackdrops = document.querySelectorAll('.modal-backdrop');
                        existingBackdrops.forEach(function(backdrop) {
                            backdrop.remove();
                        });
                    }
                });
                
                // Modal kapandığında
                modal.addEventListener('hidden.bs.modal', function() {
                    // Backdrop'u temizle
                    const backdrops = document.querySelectorAll('.modal-backdrop');
                    backdrops.forEach(function(backdrop) {
                        backdrop.remove();
                    });
                    
                    // Body'den modal class'larını kaldır
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                });
            });
        });
    </script>

    <!-- Sticky Footer CSS -->
    <style>
        /* Sticky Footer */
        html, body {
            height: 100%;
        }
        
        body {
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
        }
        
        .sticky-footer {
            margin-top: auto;
        }
        
        /* Dashboard stilleri */
        .bg-gradient-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        }
        
        .bg-gradient-dark {
            background: linear-gradient(135deg, #343a40 0%, #212529 100%);
        }
        
        .bg-gradient-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }
        
        .bg-gradient-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
        }
        
        .bg-gradient-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
        }
        
        .bg-opacity-10 {
            background-color: rgba(var(--bs-primary-rgb), 0.1) !important;
        }
        
        .table-warning {
            background-color: rgba(255, 193, 7, 0.1) !important;
        }
        
        .table-success {
            background-color: rgba(25, 135, 84, 0.1) !important;
        }
        
        /* Responsive düzenlemeler */
        @media (max-width: 768px) {
            .sticky-footer {
                font-size: 0.9rem;
                padding: 0.75rem 0 !important;
            }
            
            .card-body h3 {
                font-size: 1.5rem;
            }
            
            .card-body h4 {
                font-size: 1.25rem;
            }
        }
    </style>
</body>
</html>
