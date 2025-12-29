<?php
// FILE: resident/create-request.php
// PURPOSE: Create new waste pickup request
// WHAT THIS DOES: Form for residents to request waste collection

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../includes/functions.php';

start_secure_session();
require_role(['resident']);

$user = get_app_user($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Request - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
    <style>
        body {
            background: #f8f9fa;
        }
        
        .navbar {
            background: #4a7c59;
            color: #ffffff;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar-links a {
            color: #ffffff;
            text-decoration: none;
            margin-left: 20px;
        }
        
        .logout-btn {
            background: #e74c3c;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: 600;
        }
        
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 32px;
            color: #000000;
            margin-bottom: 10px;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 16px;
        }
        
        .form-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #000000;
            font-weight: 600;
            font-size: 14px;
        }
        
        .form-group label span {
            color: #e74c3c;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4a7c59;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 12px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .info-box {
            background: #e8f5e9;
            border-left: 4px solid #4a7c59;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            color: #000000;
        }
        
        .price-estimate {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 25px 0;
            text-align: center;
        }
        
        .price-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .price-amount {
            font-size: 36px;
            font-weight: 700;
            color: #4a7c59;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: #4a7c59;
            color: #ffffff;
            flex: 1;
        }
        
        .btn-primary:hover {
            background: #2d4a35;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #e0e0e0;
            color: #000000;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: #d0d0d0;
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #e8f5e9;
            color: #2d4a35;
            border: 1px solid #4a7c59;
        }
        
        .alert-error {
            background: #fee;
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🌱 <?php echo SITE_NAME; ?></h1>
        <div class="navbar-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="create_request.php">New Request</a>
            <a href="my_requests.php">My Requests</a>
            <a href="payments.php">Payments</a>
            <a href="profile.php">Profile</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">🗑️ Request Waste Pickup</h1>
            <p class="page-subtitle">Fill in the details below to schedule your waste collection</p>
        </div>
        
        <div class="form-card">
            <div class="info-box">
                💡 <strong>Tip:</strong> Schedule pickups at least 24 hours in advance for better service availability.
            </div>
            
            <div id="alert-container"></div>
            
            <form id="requestForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Waste Type <span>*</span></label>
                    <select name="waste_type" id="waste_type" required>
                        <option value="">Select waste type</option>
                        <option value="organic">Organic Waste (Food, Garden waste)</option>
                        <option value="recyclable">Recyclable (Plastic, Paper, Glass, Metal)</option>
                        <option value="hazardous">Hazardous (Batteries, Electronics, Chemicals)</option>
                        <option value="mixed">Mixed Waste</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Estimated Quantity <span>*</span></label>
                    <select name="quantity" required>
                        <option value="">Select quantity</option>
                        <option value="1-2 bags">1-2 bags (Small)</option>
                        <option value="3-5 bags">3-5 bags (Medium)</option>
                        <option value="6-10 bags">6-10 bags (Large)</option>
                        <option value="10+ bags">10+ bags (Extra Large)</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Pickup Date <span>*</span></label>
                        <input type="date" name="pickup_date" id="pickup_date" required>
                        <small>Minimum 24 hours from now</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Pickup Time <span>*</span></label>
                        <select name="pickup_time" required>
                            <option value="">Select time</option>
                            <option value="08:00:00">8:00 AM - 10:00 AM</option>
                            <option value="10:00:00">10:00 AM - 12:00 PM</option>
                            <option value="12:00:00">12:00 PM - 2:00 PM</option>
                            <option value="14:00:00">2:00 PM - 4:00 PM</option>
                            <option value="16:00:00">4:00 PM - 6:00 PM</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Pickup Address <span>*</span></label>
                    <textarea name="pickup_address" id="pickup_address" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    <small>Provide detailed directions (building name, apartment number, landmarks)</small>
                </div>
                
                <!-- Interactive Map for Location Selection -->
                <div class="form-group">
                    <label>Pickup Location <span>*</span></label>
                    <small style="display: block; margin-bottom: 10px;">
                        📍 Click on the map or drag the marker to set your exact pickup location
                    </small>
                    <div id="locationMap" style="width: 100%; height: 400px; border-radius: 8px; border: 2px solid #e0e0e0;"></div>
                    <div style="margin-top: 10px; display: flex; gap: 10px;">
                        <button type="button" class="btn" style="background: #2196f3; color: white;" onclick="getCurrentLocation()">
                            📍 Use My Current Location
                        </button>
                        <button type="button" class="btn" style="background: #ff9800; color: white;" onclick="searchLocation()">
                            🔍 Search Address
                        </button>
                    </div>
                    <div style="margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 5px; font-size: 13px;">
                        <strong>Selected Coordinates:</strong><br>
                        Latitude: <span id="display_lat"><?php echo $user['latitude'] ?? DEFAULT_LAT; ?></span> | 
                        Longitude: <span id="display_lng"><?php echo $user['longitude'] ?? DEFAULT_LNG; ?></span>
                    </div>
                </div>
                
                <!-- Hidden fields for coordinates -->
                <input type="hidden" name="latitude" id="latitude" value="<?php echo $user['latitude'] ?? DEFAULT_LAT; ?>">
                <input type="hidden" name="longitude" id="longitude" value="<?php echo $user['longitude'] ?? DEFAULT_LNG; ?>">
                
                <div class="form-group">
                    <label>Special Instructions (Optional)</label>
                    <textarea name="special_instructions" placeholder="E.g., Gate code, parking instructions, specific handling requirements..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Upload Image (Optional)</label>
                    <input type="file" name="waste_image" accept="image/*">
                    <small>Help collectors prepare by showing what needs to be picked up (Max 5MB)</small>
                </div>
                
                <div class="price-estimate">
                    <div class="price-label">Estimated Cost</div>
                    <div class="price-amount">KES <span id="priceAmount"><?php echo number_format(BASE_PICKUP_PRICE, 2); ?></span></div>
                    <small style="color: #666;">Base price (Distance charge will be calculated after assignment)</small>
                </div>
                
                <div class="btn-group">
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Search Address Modal -->
    <div id="searchModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
        <div class="modal-content" style="background: #ffffff; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%;">
            <h3 style="margin-bottom: 20px;">Search Location</h3>
            <input type="text" id="searchInput" placeholder="Enter address or place name..." style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; margin-bottom: 15px;">
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-primary" onclick="performSearch()" style="flex: 1;">Search</button>
                <button class="btn" style="flex: 1; background: #e0e0e0; color: #000;" onclick="closeSearchModal()">Cancel</button>
            </div>
            <div id="searchResults" style="margin-top: 15px; max-height: 300px; overflow-y: auto;"></div>
        </div>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <script>
        // Initialize map
        let map = null;
        let marker = null;
        
        // Default coordinates (Nairobi)
        let currentLat = <?php echo $user['latitude'] ?? DEFAULT_LAT; ?>;
        let currentLng = <?php echo $user['longitude'] ?? DEFAULT_LNG; ?>;
        
        // Initialize map on page load
        window.addEventListener('load', function() {
            initMap();
        });
        
        function initMap() {
            // Create map
            map = L.map('locationMap').setView([currentLat, currentLng], 13);
            
            // Add OpenStreetMap tiles
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);
            
            // Add draggable marker
            marker = L.marker([currentLat, currentLng], {
                draggable: true
            }).addTo(map);
            
            marker.bindPopup('<strong>Pickup Location</strong><br>Drag me to your exact location!').openPopup();
            
            // Update coordinates when marker is dragged
            marker.on('dragend', function(e) {
                const position = marker.getLatLng();
                updateLocation(position.lat, position.lng);
                
                // Reverse geocode to get address
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${position.lat}&lon=${position.lng}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.display_name) {
                            document.getElementById('pickup_address').value = data.display_name;
                        }
                    });
            });
            
            // Click on map to move marker
            map.on('click', function(e) {
                marker.setLatLng(e.latlng);
                updateLocation(e.latlng.lat, e.latlng.lng);
                
                // Reverse geocode
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${e.latlng.lat}&lon=${e.latlng.lng}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.display_name) {
                            document.getElementById('pickup_address').value = data.display_name;
                        }
                    });
            });
        }
        
        function updateLocation(lat, lng) {
            currentLat = lat;
            currentLng = lng;
            
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            document.getElementById('display_lat').textContent = lat.toFixed(6);
            document.getElementById('display_lng').textContent = lng.toFixed(6);
        }
        
        function getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        
                        map.setView([lat, lng], 16);
                        marker.setLatLng([lat, lng]);
                        updateLocation(lat, lng);
                        
                        // Get address
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.display_name) {
                                    document.getElementById('pickup_address').value = data.display_name;
                                }
                            });
                        
                        alert('Location updated to your current position!');
                    },
                    function(error) {
                        alert('Error getting location: ' + error.message);
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser');
            }
        }
        
        function searchLocation() {
            document.getElementById('searchModal').style.display = 'flex';
            document.getElementById('searchInput').focus();
        }
        
        function closeSearchModal() {
            document.getElementById('searchModal').style.display = 'none';
            document.getElementById('searchResults').innerHTML = '';
        }
        
        function performSearch() {
            const query = document.getElementById('searchInput').value;
            if (!query) {
                alert('Please enter a location to search');
                return;
            }
            
            const resultsDiv = document.getElementById('searchResults');
            resultsDiv.innerHTML = '<p style="text-align: center; padding: 20px;">Searching...</p>';
            
            // Use Nominatim for geocoding (free)
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&countrycodes=ke&limit=5`)
                .then(response => response.json())
                .then(data => {
                    if (data.length === 0) {
                        resultsDiv.innerHTML = '<p style="text-align: center; padding: 20px; color: #999;">No results found</p>';
                        return;
                    }
                    
                    let html = '<div style="border-top: 1px solid #e0e0e0;">';
                    data.forEach(result => {
                        html += `
                            <div style="padding: 12px; border-bottom: 1px solid #e0e0e0; cursor: pointer; transition: background 0.2s;" 
                                 onmouseover="this.style.background='#f8f9fa'" 
                                 onmouseout="this.style.background='white'"
                                 onclick="selectSearchResult(${result.lat}, ${result.lon}, '${result.display_name.replace(/'/g, "\\'")}')">
                                <strong style="color: #000;">${result.display_name}</strong>
                            </div>
                        `;
                    });
                    html += '</div>';
                    resultsDiv.innerHTML = html;
                })
                .catch(error => {
                    resultsDiv.innerHTML = '<p style="text-align: center; padding: 20px; color: #e74c3c;">Search failed. Please try again.</p>';
                });
        }
        
        function selectSearchResult(lat, lng, address) {
            map.setView([lat, lng], 16);
            marker.setLatLng([lat, lng]);
            updateLocation(lat, lng);
            document.getElementById('pickup_address').value = address;
            closeSearchModal();
        }
        
        // Allow Enter key to search
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });
        });
    
        // Existing form submission code...
        // Set minimum date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('pickup_date').min = tomorrow.toISOString().split('T')[0];
        
        // Form submission
        document.getElementById('requestForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const alertContainer = document.getElementById('alert-container');
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';
            
            const formData = new FormData(this);
            
            fetch('<?php echo SITE_URL; ?>/api/create_request.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alertContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    this.reset();
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'my_requests.php';
                    }, 2000);
                } else {
                    alertContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Request';
                }
            })
            .catch(error => {
                alertContainer.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Request';
            });
        });
    </script>
</body>
</html>