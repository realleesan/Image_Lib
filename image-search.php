<?php
require_once 'includes/config.php';

// SEO data for image search page
$seo_data = [
    'title' => 'Tìm Kiếm Sản Phẩm Bằng Hình Ảnh - Thư Viện Tranh',
    'description' => 'Tìm kiếm sản phẩm tranh dán tường bằng cách tải lên hình ảnh. Công nghệ AI giúp bạn tìm ra những sản phẩm tương tự chỉ trong vài giây.',
    'keywords' => 'tìm kiếm ảnh, tranh dán tường, tìm sản phẩm tương tự, AI search, image search',
    'og_title' => 'Tìm Kiếm Sản Phẩm Bằng Hình Ảnh',
    'og_description' => 'Upload ảnh và tìm kiếm sản phẩm tranh dán tường tương tự với công nghệ AI tiên tiến',
    'og_image' => 'https://' . $_SERVER['HTTP_HOST'] . '/assets/images/hero-banner.jpg'
];

include 'includes/header.php';
?>

<link href="<?php echo asset('assets/css/image-search.css'); ?>" rel="stylesheet" type="text/css" media="all" />
<link href="<?php echo asset('assets/css/pagination.css'); ?>" rel="stylesheet" type="text/css" media="all" />

<style>
/* Method Dropdown Styles */
.method-dropdown-container {
    text-align: center;
    margin: 20px 0;
    display: flex;
    justify-content: center;
}

.method-dropdown {
    width: 100%;
    max-width: 400px;
    padding: 12px 40px 12px 16px; /* More padding on right for arrow */
    font-size: 16px;
    font-weight: 600;
    color: #2c3e50;
    background: #fff;
    border: 2px solid #3498db;
    border-radius: 8px;
    outline: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(52, 152, 219, 0.2);
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233498db' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 16px;
}

.method-dropdown:hover {
    border-color: #2980b9;
    box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232980b9' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
}

.method-dropdown:focus {
    border-color: #2980b9;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232980b9' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6,9 12,15 18,9'%3e%3c/polyline%3e%3c/svg%3e");
}

.method-dropdown option {
    padding: 8px;
    font-size: 14px;
    color: #2c3e50;
}

/* Advanced Search Toggle Button */
.advanced-search-toggle-container {
    text-align: center;
    margin: 20px 0;
}

.advanced-search-toggle-btn {
    background: linear-gradient(45deg, #6c757d, #5a6268);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 25px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
    position: relative;
    overflow: hidden;
}

.advanced-search-toggle-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.advanced-search-toggle-btn:hover::before {
    left: 100%;
}

.advanced-search-toggle-btn:hover {
    background: linear-gradient(45deg, #5a6268, #6c757d);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
}

.advanced-search-toggle-btn i {
    margin-right: 8px;
    font-size: 13px;
}

/* Hybrid Settings Panel Styles */
.hybrid-settings-section {
    background: #f8f9fa;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    padding: 20px;
    margin: 20px 0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    opacity: 0;
    transform: translateY(-20px);
}

.hybrid-settings-section.show {
    opacity: 1;
    transform: translateY(0);
}

.hybrid-settings-header {
    text-align: center;
    margin-bottom: 15px;
}

/* Toggle button states */
.advanced-search-toggle-btn.hide-mode {
    background: linear-gradient(45deg, #e74c3c, #c0392b);
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
}

.advanced-search-toggle-btn.hide-mode:hover {
    background: linear-gradient(45deg, #c0392b, #e74c3c);
    box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
}

.advanced-search-toggle-btn.hide-mode i {
    transform: rotate(180deg);
}

.hybrid-controls {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.control-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.control-group label {
    font-weight: 600;
    color: #2c3e50;
    min-width: 80px;
    font-size: 14px;
}

.weight-slider {
    flex: 1;
    height: 6px;
    border-radius: 3px;
    background: #ddd;
    outline: none;
    -webkit-appearance: none;
    appearance: none;
}

.weight-slider::-webkit-slider-thumb {
    -webkit-appearance: none;
    appearance: none;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #3498db;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.weight-slider::-moz-range-thumb {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #3498db;
    cursor: pointer;
    border: none;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.control-group span {
    font-weight: bold;
    color: #2c3e50;
    min-width: 40px;
    text-align: center;
    font-size: 14px;
}

.btn-reset {
    background: #95a5a6;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: background 0.3s;
}

.btn-reset:hover {
    background: #7f8c8d;
}

.weight-summary {
    text-align: center;
    padding-top: 10px;
    border-top: 1px solid #dee2e6;
}

.weight-summary small {
    font-size: 12px;
    color: #6c757d;
}

#totalWeight {
    font-weight: bold;
    font-size: 14px;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .method-dropdown-container {
        padding: 0 20px; /* Add some margin on mobile */
    }
    
    .method-dropdown {
        font-size: 14px;
        padding: 10px 36px 10px 12px; /* Adjust padding for mobile */
        max-width: 100%;
    }
    
    .advanced-search-toggle-btn {
        padding: 10px 20px;
        font-size: 13px;
    }
    
    .hybrid-settings-header {
        text-align: center;
    }
    
    .hybrid-controls {
        grid-template-columns: 1fr;
    }
    
    .control-group {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .control-group label {
        min-width: auto;
    }
    
    .weight-slider {
        width: 100%;
    }
}

/* Filter Section Styles */
.filter-section {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
}

.filter-row {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.filter-groups {
    display: flex;
    gap: 20px;
    align-items: end;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #495057;
}

.filter-select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ced4da;
    border-radius: 4px;
    background-color: white;
    font-size: 14px;
}

/* Selected Tags Styles */
.selected-tags {
    margin: 15px 0;
    min-height: 20px;
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    justify-content: center;
}

.selected-tag {
    display: inline-flex;
    align-items: center;
    background: #007bff;
    color: white;
    padding: 4px 8px;
    border-radius: 15px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
}

.selected-tag:hover {
    background: #dc3545;
}

.selected-tag .tag-remove {
    margin-left: 5px;
    font-weight: bold;
    font-size: 14px;
    line-height: 1;
}

.selected-tag:hover .tag-remove {
    color: white;
}

.filter-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-top: 10px;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-primary:hover {
    background-color: #0056b3;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background-color: #545b62;
}

@media (max-width: 768px) {
    .filter-groups {
        flex-direction: column;
        gap: 15px;
    }
    
    .filter-group {
        min-width: auto;
    }
    
    .filter-actions {
        justify-content: center;
    }
}

/* Result Meta Styles */
.result-meta {
    margin: 8px 0;
    font-size: 12px;
    color: #6c757d;
}

.result-meta strong {
    color: #495057;
    margin-right: 5px;
}

.category-tag, .tag-item {
    display: inline-block;
    background: #e9ecef;
    color: #495057;
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 11px;
    margin: 1px 2px 1px 0;
}

.category-tag {
    background: #d1ecf1;
    color: #0c5460;
}

.tag-item {
    background: #f8d7da;
    color: #721c24;
}

/* Google Search Section Styles */
.google-search-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px solid #dee2e6;
    border-radius: 12px;
    padding: 40px 20px;
    margin: 20px 0;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.google-search-info {
    max-width: 500px;
    margin: 0 auto;
}

.google-search-icon {
    margin-bottom: 20px;
}

.btn-google {
    background: linear-gradient(45deg, #4285f4, #34a853);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(66, 133, 244, 0.3);
    text-decoration: none;
    display: inline-block;
}

.btn-google:hover {
    background: linear-gradient(45deg, #3367d6, #2d8f47);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(66, 133, 244, 0.4);
    color: white;
    text-decoration: none;
}

.btn-google:active {
    transform: translateY(0);
    box-shadow: 0 2px 8px rgba(66, 133, 244, 0.3);
}

.btn-google i {
    margin-right: 8px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .google-search-section {
        padding: 30px 15px;
        margin: 15px 0;
    }
    
    .google-search-icon i {
        font-size: 36px;
    }
    
    .btn-google {
        padding: 10px 20px;
        font-size: 14px;
    }
}
</style>


<div class="image-search-container">
    <!-- Header Section -->
    <div class="search-header">
        <h1>Tìm Kiếm Bằng Hình Ảnh</h1>
        <p>Tải lên hình ảnh và tìm kiếm những sản phẩm tranh dán tường tương tự trong kho của chúng tôi</p>
    </div>

    <!-- Search Method Selection -->
    <div class="search-method-section">
        <h4 style="color: #2c3e50; margin-bottom: 20px; text-align: center;">Phương pháp tìm kiếm:</h4>
        <div class="method-dropdown-container">
            <select id="searchMethodSelect" class="method-dropdown">
                <option value="hybrid" selected>Kết hợp (Khuyến nghị)</option>
                <option value="google">Tìm kiếm bằng Google</option>
                <option value="template">Template Matching (Tốt nhất cho ảnh đã chỉnh sửa)</option>
                <option value="color">Màu sắc</option>
                <option value="edge">Đường nét</option>
                <option value="lbp">Kết cấu</option>
                <option value="ocr">Nhận diện chữ (OCR)</option>
                <option value="phash">Chính xác</option>
            </select>
        </div>
    </div>

    <!-- Advanced Search Toggle Button -->
    <div class="advanced-search-toggle-container" id="advancedSearchToggleContainer" style="display: none;">
        <button type="button" id="advancedSearchToggle" class="advanced-search-toggle-btn">
            <i class="fa fa-cog"></i> Tìm kiếm nâng cao
        </button>
    </div>

    <!-- Hybrid Settings Panel (hidden by default) -->
    <div class="hybrid-settings-section" id="hybridSettingsSection" style="display: none;">
        <div class="hybrid-settings-header">
            <h4 style="color: #2c3e50; margin-bottom: 15px; text-align: center;">Cài đặt tỉ lệ Hybrid:</h4>
        </div>
        <div class="hybrid-controls">
            <div class="control-group">
                <label for="templateWeight">Template:</label>
                <input type="range" id="templateWeight" min="0" max="100" value="50" class="weight-slider">
                <span id="templateValue">50%</span>
            </div>
            <div class="control-group">
                <label for="colorWeight">Màu sắc:</label>
                <input type="range" id="colorWeight" min="0" max="100" value="35" class="weight-slider">
                <span id="colorValue">35%</span>
            </div>
            <div class="control-group">
                <label for="edgeWeight">Đường nét:</label>
                <input type="range" id="edgeWeight" min="0" max="100" value="4" class="weight-slider">
                <span id="edgeValue">4%</span>
            </div>
            <div class="control-group">
                <label for="lbpWeight">Kết cấu:</label>
                <input type="range" id="lbpWeight" min="0" max="100" value="5" class="weight-slider">
                <span id="lbpValue">5%</span>
            </div>
            <div class="control-group">
                <label for="ocrWeight">Nhận diện chữ:</label>
                <input type="range" id="ocrWeight" min="0" max="100" value="5" class="weight-slider">
                <span id="ocrValue">5%</span>
            </div>
            <div class="control-group">
                <label for="hashWeight">Chính xác:</label>
                <input type="range" id="hashWeight" min="0" max="100" value="1" class="weight-slider">
                <span id="hashValue">1%</span>
            </div>
            <div class="control-group">
                <button type="button" id="resetWeights" class="btn-reset">Đặt lại mặc định</button>
            </div>
        </div>
        <div class="weight-summary" id="weightSummary">
            <small>Tổng: <span id="totalWeight">100%</span></small>
        </div>
    </div>

    <!-- Google Search Section (hidden by default) -->
    <div class="google-search-section" id="googleSearchSection" style="display: none;">
        <div class="google-search-info">
            <div class="google-search-icon">
                <i class="fa fa-google" style="font-size: 48px; color: #4285f4; margin-bottom: 20px;"></i>
            </div>
            <h3 style="color: #2c3e50; margin-bottom: 15px;">Tìm kiếm bằng Google</h3>
            <p style="color: #6c757d; margin-bottom: 20px;">
                Sử dụng Google Search để tìm kiếm sản phẩm trong kho dữ liệu của thuvientranh.net. Có thể chuyển sang chế độ hình ảnh để upload và tìm kiếm bằng hình ảnh.
            </p>
            <div class="google-search-actions">
                <button type="button" class="btn btn-google" id="openGoogleImages">
                    <i class="fa fa-search"></i> Mở Google Search
                </button>
                <p style="font-size: 12px; color: #6c757d; margin-top: 10px;">
                    Tìm kiếm trong site thuvientranh.net - có thể chuyển sang chế độ hình ảnh
                </p>
            </div>
        </div>
    </div>

    <!-- Upload Section -->
    <div class="upload-section">
        <div class="upload-area" id="uploadArea">
            <div class="upload-icon">
                <i class="fa fa-cloud-upload"></i>
            </div>
            <div class="upload-text">Kéo thả hình ảnh vào đây</div>
            <div class="upload-subtext">hoặc</div>
            <button type="button" class="browse-btn" onclick="document.getElementById('imageInput').click()">
                Chọn từ máy tính
            </button>
            <input type="file" id="imageInput" class="file-input" accept="image/*">
            <div class="upload-subtext" style="margin-top: 15px;">
                Hỗ trợ: JPG, PNG, GIF, WEBP (Tối đa 5MB)
            </div>
        </div>

        <!-- Preview Section -->
        <div class="preview-section" id="previewSection">
            <img id="previewImage" class="preview-image" alt="Preview">
            <br>
            <button type="button" class="search-btn" id="searchBtn">
                <i class="fa fa-search"></i> Tìm Kiếm Ngay
            </button>
        </div>
    </div>

    <!-- Loading Section -->
    <div class="loading" id="loadingSection">
        <div class="loading-spinner"></div>
        <h3>Đang phân tích hình ảnh...</h3>
        <p>Vui lòng đợi trong giây lát</p>
    </div>

    <!-- Results Section -->
    <div class="results-section" id="resultsSection">
        <div class="results-header">
            <h2>Kết Quả Tìm Kiếm</h2>
            <p id="resultsCount"></p>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section" id="filterSection" style="display: none;">
            <div class="filter-row">
                <div class="filter-groups">
                    <div class="filter-group">
                        <label for="categoryFilter">Lọc theo chủ đề:</label>
                        <select id="categoryFilter" class="filter-select">
                            <option value="">Tất cả chủ đề</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="tagFilter">Lọc theo tag:</label>
                        <select id="tagFilter" class="filter-select">
                            <option value="">Chọn tag...</option>
                        </select>
                    </div>
                </div>
                <div class="selected-tags" id="selectedTags">
                    <!-- Selected tags will appear here -->
                </div>
                <div class="filter-actions">
                    <button type="button" id="applyFilter" class="btn btn-primary">Áp dụng lọc</button>
                    <button type="button" id="clearFilter" class="btn btn-secondary">Xóa lọc</button>
                </div>
            </div>
        </div>
        
        <div class="results-grid" id="resultsGrid">
            <!-- Results will be populated here -->
        </div>
    </div>
</div>

<script>
// Global variables
let selectedFile = null;
let currentPage = 1;
let totalPages = 1;
let searchMethod = 'hybrid';
let hybridWeights = {
    template: 45,
    color: 25,
    edge: 8,
    lbp: 4,
    ocr: 15,
    hash: 3
};
let allResults = []; // Store all search results for filtering
let allSearchResults = []; // Store ALL search results (not just current page)
let currentFilters = {
    category: '',
    tags: []
};
let selectedTagsList = []; // Store selected tags with id and name

// DOM elements
const uploadArea = document.getElementById('uploadArea');
const imageInput = document.getElementById('imageInput');
const previewSection = document.getElementById('previewSection');
const previewImage = document.getElementById('previewImage');
const searchBtn = document.getElementById('searchBtn');
const loadingSection = document.getElementById('loadingSection');
const resultsSection = document.getElementById('resultsSection');
const resultsGrid = document.getElementById('resultsGrid');
const resultsCount = document.getElementById('resultsCount');
const hybridSettingsSection = document.getElementById('hybridSettingsSection');
const advancedSearchToggleContainer = document.getElementById('advancedSearchToggleContainer');
const advancedSearchToggle = document.getElementById('advancedSearchToggle');

// Search method dropdown
const searchMethodSelect = document.getElementById('searchMethodSelect');

// Hybrid weight controls
const templateWeight = document.getElementById('templateWeight');
const colorWeight = document.getElementById('colorWeight');
const edgeWeight = document.getElementById('edgeWeight');
const lbpWeight = document.getElementById('lbpWeight');
const ocrWeight = document.getElementById('ocrWeight');
const hashWeight = document.getElementById('hashWeight');
const resetWeightsBtn = document.getElementById('resetWeights');

// Filter elements
const filterSection = document.getElementById('filterSection');
const categoryFilter = document.getElementById('categoryFilter');
const tagFilter = document.getElementById('tagFilter');
const selectedTagsContainer = document.getElementById('selectedTags');
const applyFilter = document.getElementById('applyFilter');
const clearFilter = document.getElementById('clearFilter');

// Google search elements
const googleSearchSection = document.getElementById('googleSearchSection');
const openGoogleImagesBtn = document.getElementById('openGoogleImages');

// Hybrid weight management
function updateWeightDisplay() {
    document.getElementById('templateValue').textContent = templateWeight.value + '%';
    document.getElementById('colorValue').textContent = colorWeight.value + '%';
    document.getElementById('edgeValue').textContent = edgeWeight.value + '%';
    document.getElementById('lbpValue').textContent = lbpWeight.value + '%';
    document.getElementById('ocrValue').textContent = ocrWeight.value + '%';
    document.getElementById('hashValue').textContent = hashWeight.value + '%';
    
    const total = parseInt(templateWeight.value) + parseInt(colorWeight.value) + parseInt(edgeWeight.value) + 
                  parseInt(lbpWeight.value) + parseInt(ocrWeight.value) + parseInt(hashWeight.value);
    document.getElementById('totalWeight').textContent = total + '%';
    
    // Change color based on total
    const totalElement = document.getElementById('totalWeight');
    if (total === 100) {
        totalElement.style.color = '#27ae60';
    } else if (total > 100) {
        totalElement.style.color = '#e74c3c';
    } else {
        totalElement.style.color = '#f39c12';
    }
}

// Auto-adjust weights to prevent exceeding 100%
function autoAdjustWeights(changedSlider) {
    const sliders = [templateWeight, colorWeight, edgeWeight, lbpWeight, ocrWeight, hashWeight];
    const values = sliders.map(slider => parseInt(slider.value));
    const total = values.reduce((sum, val) => sum + val, 0);
    
    if (total > 100) {
        // Find which slider was changed
        const changedIndex = sliders.indexOf(changedSlider);
        const otherSliders = sliders.filter((_, index) => index !== changedIndex);
        const otherValues = otherSliders.map(slider => parseInt(slider.value));
        const otherTotal = otherValues.reduce((sum, val) => sum + val, 0);
        
        // Calculate how much we need to reduce other sliders
        const excess = total - 100;
        
        // Proportionally reduce other sliders
        if (otherTotal > 0) {
            otherSliders.forEach(slider => {
                const currentValue = parseInt(slider.value);
                const proportion = currentValue / otherTotal;
                const reduction = Math.floor(excess * proportion);
                const newValue = Math.max(0, currentValue - reduction);
                slider.value = newValue;
            });
        }
        
        // Ensure the changed slider doesn't exceed its max
        const finalTotal = sliders.reduce((sum, slider) => sum + parseInt(slider.value), 0);
        if (finalTotal > 100) {
            const finalExcess = finalTotal - 100;
            changedSlider.value = Math.max(0, parseInt(changedSlider.value) - finalExcess);
        }
    }
    
    updateWeightDisplay();
}

function resetWeightsToDefault() {
    templateWeight.value = 50;
    colorWeight.value = 35;
    edgeWeight.value = 4;
    lbpWeight.value = 5;
    ocrWeight.value = 5;
    hashWeight.value = 1;
    updateWeightDisplay();
}

// Toggle advanced search settings
function toggleAdvancedSearch() {
    const isShowing = hybridSettingsSection.classList.contains('show');
    
    if (isShowing) {
        // Hide advanced settings
        hideAdvancedSettings();
    } else {
        // Show advanced settings
        showAdvancedSettings();
    }
}

function showAdvancedSettings() {
    hybridSettingsSection.style.display = 'block';
    setTimeout(() => {
        hybridSettingsSection.classList.add('show');
        // Transform button to hide mode
        advancedSearchToggle.classList.add('hide-mode');
        advancedSearchToggle.innerHTML = '<i class="fa fa-times"></i> Ẩn';
    }, 10);
}

function hideAdvancedSettings() {
    hybridSettingsSection.classList.remove('show');
    setTimeout(() => {
        hybridSettingsSection.style.display = 'none';
        // Transform button back to show mode
        advancedSearchToggle.classList.remove('hide-mode');
        advancedSearchToggle.innerHTML = '<i class="fa fa-cog"></i> Tìm kiếm nâng cao';
    }, 400);
}

function updateToggleButtonVisibility() {
    const selectedMethod = searchMethodSelect.value;
    const uploadSection = document.querySelector('.upload-section');
    
    if (selectedMethod === 'hybrid') {
        // Show toggle button for hybrid method
        advancedSearchToggleContainer.style.display = 'block';
        googleSearchSection.style.display = 'none';
        uploadSection.style.display = 'block';
    } else if (selectedMethod === 'google') {
        // Show Google search section and hide upload section
        googleSearchSection.style.display = 'block';
        advancedSearchToggleContainer.style.display = 'none';
        uploadSection.style.display = 'none';
        // Hide settings panel if it's showing
        if (hybridSettingsSection.classList.contains('show')) {
            hideAdvancedSettings();
        }
    } else {
        // Hide toggle button and Google section for other methods
        advancedSearchToggleContainer.style.display = 'none';
        googleSearchSection.style.display = 'none';
        uploadSection.style.display = 'block';
        // Also hide settings panel if it's showing
        if (hybridSettingsSection.classList.contains('show')) {
            hideAdvancedSettings();
        }
    }
}

// Initialize weight display
updateWeightDisplay();

// Event listeners for weight controls with auto-adjust
templateWeight.addEventListener('input', () => autoAdjustWeights(templateWeight));
colorWeight.addEventListener('input', () => autoAdjustWeights(colorWeight));
edgeWeight.addEventListener('input', () => autoAdjustWeights(edgeWeight));
lbpWeight.addEventListener('input', () => autoAdjustWeights(lbpWeight));
ocrWeight.addEventListener('input', () => autoAdjustWeights(ocrWeight));
hashWeight.addEventListener('input', () => autoAdjustWeights(hashWeight));
resetWeightsBtn.addEventListener('click', resetWeightsToDefault);

// Event listeners for advanced search toggle
advancedSearchToggle.addEventListener('click', toggleAdvancedSearch);

// Event listener for dropdown method selection
searchMethodSelect.addEventListener('change', updateToggleButtonVisibility);

// Event listener for Google Images button
openGoogleImagesBtn.addEventListener('click', function() {
    // Open Google Search with thuvientranh.net keyword - most effective link
    const googleSearchUrl = 'https://www.google.com/search?sa=X&sca_esv=5c87a0e2847a9f64&lns_surface=26&authuser=0&hl=vi&cs=1&udm=2&q=site%3Ahttps%3A%2F%2Fthuvientranh.net%2F&biw=1536&bih=730&dpr=1.25';
    window.open(googleSearchUrl, '_blank');
});

// Initialize toggle button visibility on page load
updateToggleButtonVisibility();

// File input change event
imageInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        handleFileSelect(file);
    }
});

// Drag and drop events
uploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', function(e) {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        const file = files[0];
        if (file.type.startsWith('image/')) {
            handleFileSelect(file);
        } else {
            alert('Vui lòng chọn file hình ảnh!');
        }
    }
});

// Handle file selection
function handleFileSelect(file) {
    // Validate file size (5MB max)
    if (file.size > 5 * 1024 * 1024) {
        alert('File quá lớn! Vui lòng chọn file nhỏ hơn 5MB.');
        return;
    }
    
    selectedFile = file;
    
    // Show preview
    const reader = new FileReader();
    reader.onload = function(e) {
        previewImage.src = e.target.result;
        previewSection.style.display = 'block';
        
        // Smooth scroll to preview
        previewSection.scrollIntoView({ behavior: 'smooth' });
    };
    reader.readAsDataURL(file);
}

// Search button click event
searchBtn.addEventListener('click', function() {
    if (!selectedFile) {
        alert('Vui lòng chọn hình ảnh trước!');
        return;
    }
    
    performSearch();
});

// Perform image search
function performSearch(page = 1) {
    // Show loading
    loadingSection.style.display = 'block';
    resultsSection.style.display = 'none';
    filterSection.style.display = 'none'; // Hide filter section during search
    
    // Hide existing pagination
    const existingPagination = document.getElementById('imageSearchPagination');
    if (existingPagination) {
        existingPagination.remove();
    }
    
    searchBtn.disabled = true;
    
    // Smooth scroll to loading
    loadingSection.scrollIntoView({ behavior: 'smooth' });
    
    // Get selected search method
    searchMethod = searchMethodSelect.value;
    currentPage = page;
    
    // Reset filters for new search
    if (page === 1) {
        currentFilters.category = '';
        currentFilters.tags = [];
        categoryFilter.value = '';
        selectedTagsList = [];
        updateSelectedTagsDisplay();
        allSearchResults = []; // Clear all search results for new search
    }
    
    // Create FormData for file upload
    const formData = new FormData();
    formData.append('image', selectedFile);
    formData.append('action', 'search');
    formData.append('method', searchMethod);
    formData.append('page', currentPage);
    
    // Add hybrid weights if hybrid method is selected
    if (searchMethod === 'hybrid') {
        formData.append('template_weight', templateWeight.value);
        formData.append('color_weight', colorWeight.value);
        formData.append('edge_weight', edgeWeight.value);
        formData.append('lbp_weight', lbpWeight.value);
        formData.append('ocr_weight', ocrWeight.value);
        formData.append('hash_weight', hashWeight.value);
        
        // Update global weights
        hybridWeights = {
            template: parseInt(templateWeight.value),
            color: parseInt(colorWeight.value),
            edge: parseInt(edgeWeight.value),
            lbp: parseInt(lbpWeight.value),
            ocr: parseInt(ocrWeight.value),
            hash: parseInt(hashWeight.value)
        };
    }
    
    // Send AJAX request
    fetch('api/image-search-handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        loadingSection.style.display = 'none';
        searchBtn.disabled = false;
        
        if (data.success) {
            // Store current page results
            allResults = data.results;
            
            // Update pagination info
            if (data.pagination) {
                totalPages = data.pagination.total_pages;
                currentPage = data.pagination.page;
            }
            
            // Show filter section
            filterSection.style.display = 'block';
            
            // Load all results for filtering if not already loaded
            if (allSearchResults.length === 0) {
                loadAllSearchResults();
            }
            
            displayResults(data.results);
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể tìm kiếm'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        loadingSection.style.display = 'none';
        searchBtn.disabled = false;
        alert('Có lỗi xảy ra khi tìm kiếm!');
    });
}

// Display search results
function displayResults(results) {
    resultsSection.style.display = 'block';
    
    if (results.length === 0) {
        resultsGrid.innerHTML = `
            <div class="no-results" style="grid-column: 1 / -1;">
                <div class="no-results-icon">
                    <i class="fa fa-search"></i>
                </div>
                <h3>Không tìm thấy sản phẩm tương tự</h3>
                <p>Thử tải lên hình ảnh khác hoặc liên hệ với chúng tôi để được hỗ trợ</p>
            </div>
        `;
        resultsCount.textContent = 'Không có kết quả nào';
        
        // Hide pagination if no results
        const existingPagination = document.getElementById('imageSearchPagination');
        if (existingPagination) {
            existingPagination.remove();
        }
    } else {
        resultsCount.textContent = `Trang ${currentPage}/${totalPages} - Hiển thị ${results.length} sản phẩm tương tự`;
        
        let html = '';
        results.forEach(result => {
            // Determine method badge
            const methodClass = result.method ? result.method.split('_')[0] : 'hybrid';
            const methodText = {
                'hybrid': 'HYBRID',
                'template': 'TEMPLATE',
                'color': 'COLOR',
                'edge': 'EDGE',
                'lbp': 'TEXTURE'
            }[methodClass] || 'SEARCH';
            
            // Build detailed scores for hybrid method
            let scoresHtml = '';
            if (result.method === 'hybrid' && (result.template_score || result.color_score || result.edge_score || result.lbp_score || result.ocr_score || result.hash_score)) {
                scoresHtml = `
                    <div class="result-scores">
                        ${result.template_score ? `<span class="score-item">Template: ${result.template_score}%</span>` : ''}
                        ${result.color_score ? `<span class="score-item">Màu: ${result.color_score}%</span>` : ''}
                        ${result.edge_score ? `<span class="score-item">Nét: ${result.edge_score}%</span>` : ''}
                        ${result.lbp_score ? `<span class="score-item">Kết cấu: ${result.lbp_score}%</span>` : ''}
                        ${result.ocr_score ? `<span class="score-item">OCR: ${result.ocr_score}%</span>` : ''}
                        ${result.hash_score ? `<span class="score-item">Hash: ${result.hash_score}%</span>` : ''}
                    </div>
                `;
            }
            
            // Build categories and tags display
            let categoriesHtml = '';
            if (result.categories && result.categories.length > 0) {
                categoriesHtml = `
                    <div class="result-meta">
                        <strong>Chủ đề:</strong> 
                        ${result.categories.map(cat => `<span class="category-tag">${cat.name}</span>`).join(', ')}
                    </div>
                `;
            }
            
            let tagsHtml = '';
            if (result.tags && result.tags.length > 0) {
                tagsHtml = `
                    <div class="result-meta">
                        <strong>Tags:</strong> 
                        ${result.tags.map(tag => `<span class="tag-item">${tag.name}</span>`).join(', ')}
                    </div>
                `;
            }
            
            html += `
                <div class="result-item">
                    <div class="method-badge ${methodClass}">${methodText}</div>
                    <div class="similarity-badge">${result.similarity}%</div>
                    <img src="${result.image}" alt="${result.title}" class="result-image" 
                         onerror="this.src='/assets/images/no-image.jpg'">
                    <div class="result-content">
                        <h3 class="result-title">${result.title}</h3>
                        <div class="product-badges">
                            ${result.is_hot ? '<span class="badge badge-hot">HOT</span>' : ''}
                            ${result.is_new ? '<span class="badge badge-new">MỚI</span>' : ''}
                        </div>
                        ${categoriesHtml}
                        ${tagsHtml}
                        ${scoresHtml}
                        ${result.note ? `<p style="font-size: 0.8rem; color: #7f8c8d; margin-top: 5px;">${result.note}</p>` : ''}
                        <a href="/tranh/${result.product_id}" class="btn btn-primary" style="margin-top: 10px;">
                            Xem Chi Tiết
                        </a>
                    </div>
                </div>
            `;
        });
        
        resultsGrid.innerHTML = html;
        
        // Add pagination if multiple pages
        if (totalPages > 1) {
            addPagination();
        } else {
            // Remove existing pagination if only one page
            const existingPagination = document.getElementById('imageSearchPagination');
            if (existingPagination) {
                existingPagination.remove();
            }
        }
    }
    
    // Smooth scroll to results
    resultsSection.scrollIntoView({ behavior: 'smooth' });
}

// Add pagination to results
function addPagination() {
    // Remove existing pagination
    const existingPagination = document.getElementById('imageSearchPagination');
    if (existingPagination) {
        existingPagination.remove();
    }
    
    // Create pagination container
    const paginationContainer = document.createElement('div');
    paginationContainer.id = 'imageSearchPagination';
    paginationContainer.className = 'pagination-container';
    
    // Create pagination list
    const paginationList = document.createElement('ul');
    paginationList.className = 'pagination-list';
    
    // Previous button
    if (currentPage > 1) {
        const prevItem = document.createElement('li');
        prevItem.className = 'pagination-item';
        prevItem.innerHTML = `<a href="#" class="pagination-link" onclick="performSearch(${currentPage - 1}); return false;">&laquo; Trước</a>`;
        paginationList.appendChild(prevItem);
    }
    
    // Page numbers
    const startPage = Math.max(1, currentPage - 3);
    const endPage = Math.min(totalPages, currentPage + 3);
    
    // First page with ellipsis
    if (startPage > 1) {
        const firstItem = document.createElement('li');
        firstItem.className = 'pagination-item';
        firstItem.innerHTML = `<a href="#" class="pagination-link" onclick="performSearch(1); return false;">1</a>`;
        paginationList.appendChild(firstItem);
        
        if (startPage > 2) {
            const ellipsisItem = document.createElement('li');
            ellipsisItem.className = 'pagination-item pagination-ellipsis';
            ellipsisItem.textContent = '...';
            paginationList.appendChild(ellipsisItem);
        }
    }
    
    // Page numbers
    for (let i = startPage; i <= endPage; i++) {
        const pageItem = document.createElement('li');
        pageItem.className = 'pagination-item';
        if (i === currentPage) {
            pageItem.className += ' active';
        }
        pageItem.innerHTML = `<a href="#" class="pagination-link" onclick="performSearch(${i}); return false;">${i}</a>`;
        paginationList.appendChild(pageItem);
    }
    
    // Last page with ellipsis
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            const ellipsisItem = document.createElement('li');
            ellipsisItem.className = 'pagination-item pagination-ellipsis';
            ellipsisItem.textContent = '...';
            paginationList.appendChild(ellipsisItem);
        }
        
        const lastItem = document.createElement('li');
        lastItem.className = 'pagination-item';
        lastItem.innerHTML = `<a href="#" class="pagination-link" onclick="performSearch(${totalPages}); return false;">${totalPages}</a>`;
        paginationList.appendChild(lastItem);
    }
    
    // Next button
    if (currentPage < totalPages) {
        const nextItem = document.createElement('li');
        nextItem.className = 'pagination-item';
        nextItem.innerHTML = `<a href="#" class="pagination-link" onclick="performSearch(${currentPage + 1}); return false;">Tiếp &raquo;</a>`;
        paginationList.appendChild(nextItem);
    }
    
    paginationContainer.appendChild(paginationList);
    
    // Add pagination after results section
    resultsSection.parentNode.insertBefore(paginationContainer, resultsSection.nextSibling);
}

// Load all search results for filtering
function loadAllSearchResults() {
    if (!selectedFile) return;
    
    const formData = new FormData();
    formData.append('image', selectedFile);
    formData.append('action', 'search');
    formData.append('method', searchMethod);
    formData.append('get_all_results', '1');
    
    // Add hybrid weights if hybrid method is selected
    if (searchMethod === 'hybrid') {
        formData.append('template_weight', templateWeight.value);
        formData.append('color_weight', colorWeight.value);
        formData.append('edge_weight', edgeWeight.value);
        formData.append('lbp_weight', lbpWeight.value);
        formData.append('ocr_weight', ocrWeight.value);
        formData.append('hash_weight', hashWeight.value);
    }
    
    fetch('api/image-search-handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            allSearchResults = data.results;
        }
    })
    .catch(error => {
        console.error('Error loading all results:', error);
    });
}

// Load categories and tags for filter
function loadFilterOptions() {
    // Load categories
    fetch('api/get-filter-options.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Populate category filter
                const categorySelect = categoryFilter;
                categorySelect.innerHTML = '<option value="">Tất cả chủ đề</option>';
                data.categories.forEach(category => {
                    const option = document.createElement('option');
                    option.value = category.id;
                    option.textContent = category.name;
                    categorySelect.appendChild(option);
                });
                
                // Populate tag filter (single select)
                const tagSelect = tagFilter;
                tagSelect.innerHTML = '<option value="">Chọn tag...</option>';
                data.tags.forEach(tag => {
                    const option = document.createElement('option');
                    option.value = tag.id;
                    option.textContent = tag.name;
                    tagSelect.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error loading filter options:', error);
        });
}

// Add tag to selected list
function addTag(tagId, tagName) {
    // Check if tag already exists
    if (selectedTagsList.some(tag => tag.id == tagId)) {
        return; // Tag already selected
    }
    
    // Add to selected tags list
    selectedTagsList.push({ id: tagId, name: tagName });
    
    // Update display
    updateSelectedTagsDisplay();
    
    // Reset dropdown
    tagFilter.value = '';
}

// Remove tag from selected list
function removeTag(tagId) {
    selectedTagsList = selectedTagsList.filter(tag => tag.id != tagId);
    updateSelectedTagsDisplay();
}

// Update selected tags display
function updateSelectedTagsDisplay() {
    selectedTagsContainer.innerHTML = '';
    
    selectedTagsList.forEach(tag => {
        const tagElement = document.createElement('div');
        tagElement.className = 'selected-tag';
        tagElement.innerHTML = `
            ${tag.name}
            <span class="tag-remove">×</span>
        `;
        tagElement.onclick = () => removeTag(tag.id);
        selectedTagsContainer.appendChild(tagElement);
    });
}

// Apply filters to results
function applyFilters() {
    const categoryId = categoryFilter.value;
    const selectedTagIds = selectedTagsList.map(tag => tag.id.toString());
    
    currentFilters.category = categoryId;
    currentFilters.tags = selectedTagIds;
    
    // Filter results from ALL search results, not just current page
    let filteredResults = allSearchResults.length > 0 ? allSearchResults : allResults;
    
    if (categoryId) {
        filteredResults = filteredResults.filter(result => 
            result.categories && result.categories.some(cat => cat.id == categoryId)
        );
    }
    
    if (selectedTagIds.length > 0) {
        filteredResults = filteredResults.filter(result => 
            result.tags && result.tags.some(tag => selectedTagIds.includes(tag.id.toString()))
        );
    }
    
    // Update allResults with filtered results
    allResults = filteredResults;
    
    // Reset pagination
    currentPage = 1;
    totalPages = Math.ceil(filteredResults.length / 21);
    
    // Display filtered results
    displayFilteredResults(filteredResults);
}

// Clear filters
function clearFilters() {
    categoryFilter.value = '';
    selectedTagsList = [];
    updateSelectedTagsDisplay();
    currentFilters.category = '';
    currentFilters.tags = [];
    
    // Restore all search results
    allResults = allSearchResults.length > 0 ? allSearchResults : allResults;
    
    // Reset pagination
    currentPage = 1;
    totalPages = Math.ceil(allResults.length / 21);
    
    // Display all results
    displayFilteredResults(allResults);
}

// Display filtered results
function displayFilteredResults(results) {
    const startIndex = (currentPage - 1) * 21;
    const endIndex = startIndex + 21;
    const pageResults = results.slice(startIndex, endIndex);
    
    displayResults(pageResults);
}

// Event listeners for filter
applyFilter.addEventListener('click', applyFilters);
clearFilter.addEventListener('click', clearFilters);

// Tag dropdown change event
tagFilter.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.value && selectedOption.value !== '') {
        addTag(selectedOption.value, selectedOption.textContent);
    }
});

// Load filter options on page load
document.addEventListener('DOMContentLoaded', function() {
    loadFilterOptions();
});
</script>

<?php include 'includes/footer.php'; ?>
