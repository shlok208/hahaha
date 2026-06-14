/* assets/js/main.js */
/* Interactive UI & Validation Script */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Language Changer Selector
    const langSelect = document.getElementById('langSelect');
    if (langSelect) {
        langSelect.addEventListener('change', function() {
            const selectedLang = this.value;
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('lang', selectedLang);
            window.location.href = currentUrl.toString();
        });
    }

    // 2. Register Form Password Strength Meter & Client Validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const mobileInput = document.getElementById('mobile');
        
        // Password strength meter
        passwordInput.addEventListener('input', function() {
            const val = this.value;
            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            
            // Render
            strengthBar.className = 'strength-bar';
            if (val.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.innerText = '';
            } else if (score <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.innerText = strengthText.dataset.weak || 'Weak Password';
                strengthText.style.color = '#D0021B';
            } else if (score <= 4) {
                strengthBar.classList.add('strength-medium');
                strengthText.innerText = strengthText.dataset.medium || 'Medium Strength';
                strengthText.style.color = '#FF9933';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.innerText = strengthText.dataset.strong || 'Strong Password';
                strengthText.style.color = '#138808';
            }
        });

        // Registration form submit and validation
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault(); // Stop native post
            
            // Basic values
            const name = document.getElementById('name').value.trim();
            const mobile = mobileInput.value.trim();
            const email = document.getElementById('email').value.trim();
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            const address = document.getElementById('address').value.trim();
            const ward = document.getElementById('ward').value;
            
            // Errors check
            if (!name || !mobile || !email || !password || !confirm || !address || !ward) {
                alert("Please fill all required fields.");
                return false;
            }
            
            // Mobile checks
            if (!/^\d{10}$/.test(mobile)) {
                alert("Mobile number must be exactly 10 digits.");
                return false;
            }
            
            // Password match
            if (password !== confirm) {
                alert("Passwords do not match.");
                return false;
            }
            
            if (password.length < 6) {
                alert("Password must be at least 6 characters long.");
                return false;
            }
            
            // Show OTP modal
            const otpModal = document.getElementById('otpModal');
            if (otpModal) {
                otpModal.style.display = 'flex';
                // Autofill OTP
                document.getElementById('otp_code').value = '1234';
            }
        });
        
        // Confirm OTP Submission
        const verifyOtpBtn = document.getElementById('verifyOtpBtn');
        if (verifyOtpBtn) {
            verifyOtpBtn.addEventListener('click', function() {
                const code = document.getElementById('otp_code').value;
                if (code === '1234') {
                    // Correct, submit form programmatically
                    registerForm.submit();
                } else {
                    alert("Invalid OTP code. Please enter '1234' for demo verification.");
                }
            });
        }
        
        // Close Modal
        const closeModal = document.querySelector('.modal-close');
        if (closeModal) {
            closeModal.addEventListener('click', function() {
                document.getElementById('otpModal').style.display = 'none';
            });
        }
    }

    // 3. Forgot Password Modal
    const forgotLink = document.getElementById('forgotPasswordLink');
    if (forgotLink) {
        forgotLink.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('forgotModal').style.display = 'flex';
        });
    }
    const closeForgot = document.getElementById('closeForgot');
    if (closeForgot) {
        closeForgot.addEventListener('click', function() {
            document.getElementById('forgotModal').style.display = 'none';
        });
    }

    // 4. Complaint Registration Category & Sub-Category Loader
    const categorySelect = document.getElementById('complaint_category');
    if (categorySelect) {
        const subCategoryGroup = document.getElementById('sub_category_group');
        const subCategorySelect = document.getElementById('complaint_sub_category');
        
        const subCategories = {
            'Road & Potholes': ['Potholes & Patching', 'Road Sinking', 'Tar Road Reconstruction', 'Footpath Damage'],
            'Garbage Collection': ['Uncleaned Garbage Pile', 'Sanitation Bin Missing', 'Daily Garbage Van Missed', 'Debris Dumping'],
            'Water Leakage': ['Broken Pipeline', 'Municipal Tank Overflow', 'Contaminated Supply', 'No Water Supply'],
            'Street Lights': ['Sparking Light Pole', 'Entire Street Dark', 'Timer Off Schedule', 'Damaged Bracket'],
            'Drainage Blockage': ['Sewage Overflow', 'Clogged Storm Drain', 'Manhole Cover Missing', 'Odor Issue'],
            'Illegal Construction': ['Encroachment of Common Area', 'Building Violation', 'No Safety Nets', 'Demolition Request'],
            'Stray Animals': ['Stray Cattle Traffic Menace', 'Rabid Stray Dogs', 'Monkey Troop Menace', 'Deceased Animal Disposal'],
            'Other Municipal Issues': ['Public Park Maintenance', 'Noise Complaint', 'Tax Billing Query', 'General Request']
        };

        categorySelect.addEventListener('change', function() {
            const cat = this.value;
            subCategorySelect.innerHTML = '';
            
            if (cat && subCategories[cat]) {
                // Populate
                subCategories[cat].forEach(function(sub) {
                    const opt = document.createElement('option');
                    opt.value = sub;
                    opt.textContent = sub;
                    subCategorySelect.appendChild(opt);
                });
                subCategoryGroup.style.display = 'block';
                subCategorySelect.classList.remove('sub-cat-select');
            } else {
                subCategoryGroup.style.display = 'none';
                subCategorySelect.classList.add('sub-cat-select');
            }
        });
        
        // Description live character count
        const descTextarea = document.getElementById('complaint_desc');
        const charCounter = document.getElementById('char_counter');
        
        if (descTextarea && charCounter) {
            descTextarea.addEventListener('input', function() {
                const len = this.value.length;
                charCounter.textContent = len;
                if (len < 30 || len > 500) {
                    charCounter.style.color = '#D0021B';
                } else {
                    charCounter.style.color = '#138808';
                }
            });
        }
        
        // GPS Geolocation API trigger
        const gpsBtn = document.getElementById('gps_trigger');
        if (gpsBtn) {
            gpsBtn.addEventListener('click', function() {
                const latField = document.getElementById('latitude');
                const lngField = document.getElementById('longitude');
                const gpsStatus = document.getElementById('gps_status');
                
                if (navigator.geolocation) {
                    gpsStatus.textContent = "Requesting satellite coordinates...";
                    gpsStatus.style.color = "var(--navy)";
                    
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            latField.value = position.coords.latitude.toFixed(6);
                            lngField.value = position.coords.longitude.toFixed(6);
                            gpsStatus.textContent = "Coordinates locked: " + latField.value + ", " + lngField.value;
                            gpsStatus.style.color = "#138808";
                        },
                        function(error) {
                            // Mocking Geolocation on failure or block for simple demo experience
                            const mockLat = (23.0225 + (Math.random() - 0.5) * 0.05).toFixed(6);
                            const mockLng = (72.5714 + (Math.random() - 0.5) * 0.05).toFixed(6);
                            latField.value = mockLat;
                            lngField.value = mockLng;
                            gpsStatus.textContent = "Mock Coordinates Loaded: " + mockLat + ", " + mockLng;
                            gpsStatus.style.color = "#FF9933";
                        },
                        { enableHighAccuracy: true, timeout: 6000 }
                    );
                } else {
                    gpsStatus.textContent = "Geolocation is not supported by your browser.";
                    gpsStatus.style.color = "#D0021B";
                }
            });
        }
        
        // Photo preview thumbnail
        const photoInput = document.getElementById('photo_upload');
        if (photoInput) {
            photoInput.addEventListener('change', function() {
                const file = this.files[0];
                const previewWrap = document.getElementById('preview_wrap');
                const previewImg = document.getElementById('preview_img');
                
                if (file) {
                    // Check size limit
                    if (file.size > 2 * 1024 * 1024) {
                        alert("File size exceeds 2MB limit. Please choose a smaller image.");
                        this.value = '';
                        previewWrap.style.display = 'none';
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImg.src = e.target.result;
                        previewWrap.style.display = 'block';
                    }
                    reader.readAsDataURL(file);
                } else {
                    previewWrap.style.display = 'none';
                }
            });
        }
    }

    // 5. Expandable Citizen Replies Rows
    const expandableHeaders = document.querySelectorAll('.expandable-header');
    expandableHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const bodyId = this.dataset.target;
            const bodyRow = document.getElementById(bodyId);
            if (bodyRow) {
                if (bodyRow.style.display === 'none' || bodyRow.style.display === '') {
                    bodyRow.style.display = 'table-row';
                    this.classList.add('row-expanded');
                } else {
                    bodyRow.style.display = 'none';
                    this.classList.remove('row-expanded');
                }
            }
        });
    });
});

// 6. Custom Canvas Charts for Admin Dashboard
function renderAdminCharts(categoryData, dailyData) {
    // CATEGORY BAR CHART
    const catCanvas = document.getElementById('categoryChart');
    if (catCanvas) {
        const ctx = catCanvas.getContext('2d');
        const width = catCanvas.width;
        const height = catCanvas.height;
        ctx.clearRect(0, 0, width, height);

        // Data processing
        const keys = Object.keys(categoryData);
        const values = Object.values(categoryData);
        const maxVal = Math.max(...values, 5); // scale at least to 5
        const barCount = keys.length;
        
        const padding = 40;
        const chartHeight = height - padding * 2;
        const chartWidth = width - padding * 2;
        const barWidth = (chartWidth / barCount) - 15;
        
        // Draw Axes
        ctx.strokeStyle = '#dee2e6';
        ctx.lineWidth = 1;
        ctx.beginPath();
        // X-Axis
        ctx.moveTo(padding, height - padding);
        ctx.lineTo(width - padding, height - padding);
        // Y-Axis
        ctx.moveTo(padding, padding);
        ctx.lineTo(padding, height - padding);
        ctx.stroke();

        // Draw Bars
        for (let i = 0; i < barCount; i++) {
            const val = values[i];
            const barHeight = (val / maxVal) * chartHeight;
            const x = padding + i * (chartWidth / barCount) + 7;
            const y = height - padding - barHeight;

            // Draw Bar
            ctx.fillStyle = i % 2 === 0 ? '#002147' : '#FF9933';
            ctx.fillRect(x, y, barWidth, barHeight);

            // Draw Value Labels
            ctx.fillStyle = '#212529';
            ctx.font = 'bold 10px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(val, x + barWidth/2, y - 5);

            // Draw Category Text (Truncated)
            ctx.fillStyle = '#6c757d';
            ctx.font = '8px sans-serif';
            let label = keys[i];
            if (label.length > 8) label = label.substring(0, 8) + '..';
            ctx.fillText(label, x + barWidth/2, height - padding + 15);
        }
        
        // Chart title
        ctx.fillStyle = '#002147';
        ctx.font = 'bold 12px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText("Total Grievances by Category", padding, padding - 15);
    }

    // DAILY SUBMISSIONS LINE CHART
    const lineCanvas = document.getElementById('dailyChart');
    if (lineCanvas) {
        const ctx = lineCanvas.getContext('2d');
        const width = lineCanvas.width;
        const height = lineCanvas.height;
        ctx.clearRect(0, 0, width, height);

        // Data processing
        const keys = Object.keys(dailyData);
        const values = Object.values(dailyData);
        const maxVal = Math.max(...values, 5);
        const pointCount = keys.length;
        
        const padding = 40;
        const chartHeight = height - padding * 2;
        const chartWidth = width - padding * 2;
        
        // Draw Axes
        ctx.strokeStyle = '#dee2e6';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(padding, height - padding);
        ctx.lineTo(width - padding, height - padding);
        ctx.moveTo(padding, padding);
        ctx.lineTo(padding, height - padding);
        ctx.stroke();

        if (pointCount > 0) {
            ctx.strokeStyle = '#138808';
            ctx.lineWidth = 2.5;
            ctx.beginPath();
            
            const points = [];
            for (let i = 0; i < pointCount; i++) {
                const val = values[i];
                const x = padding + i * (chartWidth / (pointCount - 1 || 1));
                const y = height - padding - (val / maxVal) * chartHeight;
                points.push({x, y, val, label: keys[i]});
                
                if (i === 0) {
                    ctx.moveTo(x, y);
                } else {
                    ctx.lineTo(x, y);
                }
            }
            ctx.stroke();

            // Draw points & labels
            points.forEach((pt, index) => {
                ctx.fillStyle = '#002147';
                ctx.beginPath();
                ctx.arc(pt.x, pt.y, 4, 0, Math.PI * 2);
                ctx.fill();

                // Value Text on hover style
                ctx.fillStyle = '#212529';
                ctx.font = 'bold 9px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(pt.val, pt.x, pt.y - 8);

                // Date label (Only draw every 5th label to avoid overlap)
                if (pointCount < 10 || index % Math.ceil(pointCount/6) === 0 || index === pointCount - 1) {
                    ctx.fillStyle = '#6c757d';
                    ctx.font = '8px sans-serif';
                    // Extract DD/MM
                    let datePart = pt.label;
                    if (datePart.includes('-')) {
                        const parts = datePart.split('-');
                        datePart = parts[2] + '/' + parts[1];
                    }
                    ctx.fillText(datePart, pt.x, height - padding + 15);
                }
            });
        }
        
        // Title
        ctx.fillStyle = '#002147';
        ctx.font = 'bold 12px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText("Submissions Over Last 30 Days", padding, padding - 15);
    }
}
