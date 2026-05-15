<!doctype html>
<html lang="vi" class="h-full">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hệ thống quản lý kho - Đăng nhập</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="/_sdk/element_sdk.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@300;400;500;600;700;800&amp;display=swap" rel="stylesheet">
  <style>
    body {
      box-sizing: border-box;
    }

    * {
      font-family: 'Exo 2', sans-serif;
    }

    .warehouse-gradient {
      background: linear-gradient(135deg, #0a1628 0%, #1a365d 50%, #2563eb 100%);
    }

    .glass-effect {
      backdrop-filter: blur(10px);
      background: rgba(255, 255, 255, 0.95);
    }

    .input-field {
      transition: all 0.3s ease;
    }

    .input-field:focus {
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .btn-login {
      background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
      transition: all 0.3s ease;
    }

    .btn-login:hover {
      background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
      transform: translateY(-2px);
      box-shadow: 0 10px 30px rgba(37, 99, 235, 0.4);
    }

    .warehouse-scene {
      position: relative;
      overflow: hidden;
    }

    .shelf-row {
      animation: pulse-glow 3s ease-in-out infinite;
    }

    @keyframes pulse-glow {

      0%,
      100% {
        opacity: 0.8;
      }

      50% {
        opacity: 1;
      }
    }

    .data-flow {
      animation: flow 2s ease-in-out infinite;
    }

    @keyframes flow {

      0%,
      100% {
        transform: translateY(0);
        opacity: 0.6;
      }

      50% {
        transform: translateY(-5px);
        opacity: 1;
      }
    }

    .scan-line {
      animation: scan 2.5s ease-in-out infinite;
    }

    @keyframes scan {
      0% {
        transform: translateY(-100%);
        opacity: 0;
      }

      50% {
        opacity: 1;
      }

      100% {
        transform: translateY(100%);
        opacity: 0;
      }
    }
  </style>
  <style>
    @view-transition {
      navigation: auto;
    }
  </style>
  <script src="/_sdk/data_sdk.js" type="text/javascript"></script>
</head>

<body class="h-full">
  <div id="app-container" class="h-full w-full flex flex-col overflow-auto" style="background: linear-gradient(180deg, #f8fafc 0%, #e2e8f0 100%);"><!-- Header -->
    <header id="header-bar" class="flex-shrink-0 flex items-center justify-between px-6 py-3 shadow-lg" style="background: linear-gradient(90deg, #0f172a 0%, #1e3a8a 100%);">
      <div class="flex items-center gap-3"><!-- Star Icon -->
        <div class="relative">
          <svg class="w-8 h-8" viewbox="0 0 40 40" fill="none">
            <polygon points="20,2 25,15 39,15 28,24 32,38 20,30 8,38 12,24 1,15 15,15" fill="url(#starGradient)" />
            <defs>
              <lineargradient id="starGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" style="stop-color:#fbbf24" />
                <stop offset="100%" style="stop-color:#f59e0b" />
              </lineargradient>
            </defs>
          </svg>
          <div class="absolute inset-0 animate-ping opacity-30">
            <svg class="w-8 h-8" viewbox="0 0 40 40" fill="none">
              <polygon points="20,2 25,15 39,15 28,24 32,38 20,30 8,38 12,24 1,15 15,15" fill="#fbbf24" />
            </svg>
          </div>
        </div><span id="system-title" class="text-lg font-bold tracking-wide" style="color: #ffffff;">Hệ thống quản lý kho</span>
      </div>
      <div class="flex items-center gap-4">
      </div>
    </header><!-- Main Content -->
    <main class="flex-1 flex flex-col lg:flex-row min-h-0"><!-- Left Side - Warehouse Illustration -->
      <div class="lg:w-1/2 warehouse-scene warehouse-gradient flex items-center justify-center p-8 relative overflow-hidden"><!-- Background Grid Pattern -->
        <div class="absolute inset-0 opacity-10">
          <svg width="100%" height="100%">
            <defs>
              <pattern id="grid" width="40" height="40" patternunits="userSpaceOnUse">
                <path d="M 40 0 L 0 0 0 40" fill="none" stroke="white" stroke-width="0.5" />
              </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)" />
          </svg>
        </div><!-- Warehouse SVG Illustration -->
        <div class="relative w-full max-w-lg">
          <svg viewbox="0 0 500 400" class="w-full h-auto drop-shadow-2xl"><!-- Warehouse Background -->
            <defs>
              <lineargradient id="floorGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" style="stop-color:#334155" />
                <stop offset="100%" style="stop-color:#1e293b" />
              </lineargradient>
              <lineargradient id="shelfGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#475569" />
                <stop offset="100%" style="stop-color:#64748b" />
              </lineargradient>
              <lineargradient id="lightGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" style="stop-color:#ffffff;stop-opacity:0.8" />
                <stop offset="100%" style="stop-color:#ffffff;stop-opacity:0" />
              </lineargradient>
            </defs> <!-- Floor -->
            <polygon points="50,350 450,350 500,400 0,400" fill="url(#floorGrad)" /> <!-- Left Shelves -->
            <g class="shelf-row">
              <rect x="60" y="100" width="80" height="250" fill="url(#shelfGrad)" rx="2" />
              <rect x="65" y="110" width="70" height="35" fill="#3b82f6" opacity="0.8" rx="2" />
              <rect x="65" y="155" width="70" height="35" fill="#22c55e" opacity="0.8" rx="2" />
              <rect x="65" y="200" width="70" height="35" fill="#f59e0b" opacity="0.8" rx="2" />
              <rect x="65" y="245" width="70" height="35" fill="#ef4444" opacity="0.8" rx="2" />
              <rect x="65" y="290" width="70" height="35" fill="#8b5cf6" opacity="0.8" rx="2" />
            </g>
            <g class="shelf-row" style="animation-delay: 0.5s;">
              <rect x="150" y="120" width="70" height="230" fill="url(#shelfGrad)" rx="2" />
              <rect x="155" y="130" width="60" height="30" fill="#06b6d4" opacity="0.8" rx="2" />
              <rect x="155" y="170" width="60" height="30" fill="#ec4899" opacity="0.8" rx="2" />
              <rect x="155" y="210" width="60" height="30" fill="#84cc16" opacity="0.8" rx="2" />
              <rect x="155" y="250" width="60" height="30" fill="#f97316" opacity="0.8" rx="2" />
              <rect x="155" y="290" width="60" height="30" fill="#6366f1" opacity="0.8" rx="2" />
            </g> <!-- Right Shelves -->
            <g class="shelf-row" style="animation-delay: 1s;">
              <rect x="360" y="100" width="80" height="250" fill="url(#shelfGrad)" rx="2" />
              <rect x="365" y="110" width="70" height="35" fill="#14b8a6" opacity="0.8" rx="2" />
              <rect x="365" y="155" width="70" height="35" fill="#a855f7" opacity="0.8" rx="2" />
              <rect x="365" y="200" width="70" height="35" fill="#eab308" opacity="0.8" rx="2" />
              <rect x="365" y="245" width="70" height="35" fill="#0ea5e9" opacity="0.8" rx="2" />
              <rect x="365" y="290" width="70" height="35" fill="#f43f5e" opacity="0.8" rx="2" />
            </g>
            <g class="shelf-row" style="animation-delay: 1.5s;">
              <rect x="280" y="120" width="70" height="230" fill="url(#shelfGrad)" rx="2" />
              <rect x="285" y="130" width="60" height="30" fill="#10b981" opacity="0.8" rx="2" />
              <rect x="285" y="170" width="60" height="30" fill="#3b82f6" opacity="0.8" rx="2" />
              <rect x="285" y="210" width="60" height="30" fill="#f59e0b" opacity="0.8" rx="2" />
              <rect x="285" y="250" width="60" height="30" fill="#8b5cf6" opacity="0.8" rx="2" />
              <rect x="285" y="290" width="60" height="30" fill="#ef4444" opacity="0.8" rx="2" />
            </g> <!-- Ceiling Lights -->
            <g>
              <rect x="100" y="30" width="8" height="40" fill="#94a3b8" />
              <ellipse cx="104" cy="75" rx="30" ry="8" fill="url(#lightGrad)" />
              <rect x="245" y="30" width="8" height="40" fill="#94a3b8" />
              <ellipse cx="249" cy="75" rx="30" ry="8" fill="url(#lightGrad)" />
              <rect x="390" y="30" width="8" height="40" fill="#94a3b8" />
              <ellipse cx="394" cy="75" rx="30" ry="8" fill="url(#lightGrad)" />
            </g> <!-- Aisle (perspective path) -->
            <polygon points="230,350 270,350 320,400 180,400" fill="#1e293b" opacity="0.5" /> <!-- Hand with Tablet -->
            <g transform="translate(180, 200)"><!-- Arm -->
              <path d="M 20 180 Q 30 140 50 120 L 70 130 Q 50 150 45 180 Z" fill="#d4a574" /> <!-- Hand -->
              <ellipse cx="55" cy="115" rx="18" ry="12" fill="#d4a574" /> <!-- Tablet Device -->
              <rect x="25" y="30" width="100" height="75" rx="6" fill="#1e293b" stroke="#475569" stroke-width="2" />
              <rect x="30" y="35" width="90" height="62" rx="3" fill="#0f172a" /> <!-- Tablet Screen Content - Dashboard -->
              <g class="data-flow"><!-- Header bar -->
                <rect x="32" y="37" width="86" height="8" fill="#1e40af" /> <!-- Charts -->
                <rect x="34" y="48" width="25" height="20" fill="#1e3a8a" rx="2" />
                <rect x="37" y="62" width="4" height="4" fill="#3b82f6" />
                <rect x="43" y="58" width="4" height="8" fill="#60a5fa" />
                <rect x="49" y="54" width="4" height="12" fill="#3b82f6" />
                <rect x="55" y="60" width="4" height="6" fill="#60a5fa" /> <!-- Pie chart -->
                <circle cx="74" cy="58" r="9" fill="#1e3a8a" />
                <path d="M 74 49 A 9 9 0 0 1 83 58 L 74 58 Z" fill="#3b82f6" />
                <path d="M 74 58 L 83 58 A 9 9 0 0 1 74 67 Z" fill="#60a5fa" /> <!-- Line chart area -->
                <rect x="85" y="48" width="30" height="20" fill="#1e3a8a" rx="2" />
                <polyline points="88,62 93,58 98,60 103,55 108,57 112,52" stroke="#3b82f6" stroke-width="1.5" fill="none" /> <!-- Stats boxes -->
                <rect x="34" y="72" width="20" height="10" fill="#22c55e" rx="1" />
                <rect x="58" y="72" width="20" height="10" fill="#f59e0b" rx="1" />
                <rect x="82" y="72" width="20" height="10" fill="#3b82f6" rx="1" />
                <rect x="106" y="72" width="8" height="10" fill="#8b5cf6" rx="1" /> <!-- Numbers on stats -->
                <text x="39" y="80" fill="white" font-size="5" font-weight="bold">
                  247
                </text>
                <text x="63" y="80" fill="white" font-size="5" font-weight="bold">
                  89
                </text>
                <text x="87" y="80" fill="white" font-size="5" font-weight="bold">
                  156
                </text> <!-- Progress bars -->
                <rect x="34" y="86" width="80" height="3" fill="#334155" rx="1" />
                <rect x="34" y="86" width="55" height="3" fill="#3b82f6" rx="1" />
                <rect x="34" y="91" width="80" height="3" fill="#334155" rx="1" />
                <rect x="34" y="91" width="38" height="3" fill="#22c55e" rx="1" />
              </g> <!-- Scan line effect -->
              <rect x="30" y="35" width="90" height="2" fill="url(#lightGrad)" class="scan-line" opacity="0.5" /> <!-- Tablet home button -->
              <circle cx="75" cy="103" r="3" fill="#475569" />
            </g> <!-- Floating data indicators -->
            <g class="data-flow" style="animation-delay: 0.3s;">
              <circle cx="120" cy="80" r="15" fill="#3b82f6" opacity="0.3" />
              <text x="120" y="84" text-anchor="middle" fill="white" font-size="10" font-weight="bold">
                📦
              </text>
            </g>
            <g class="data-flow" style="animation-delay: 0.8s;">
              <circle cx="380" cy="70" r="15" fill="#22c55e" opacity="0.3" />
              <text x="380" y="74" text-anchor="middle" fill="white" font-size="10" font-weight="bold">
                ✓
              </text>
            </g>
            <g class="data-flow" style="animation-delay: 1.2s;">
              <circle cx="250" cy="100" r="12" fill="#f59e0b" opacity="0.3" />
              <text x="250" y="104" text-anchor="middle" fill="white" font-size="9" font-weight="bold">
                📊
              </text>
            </g>
          </svg><!-- Tagline -->
          <div class="text-center mt-6">
            <h2 class="text-2xl font-bold mb-2" style="color: #ffffff;">Quản lý kho</h2>
            <p class="text-blue-200 text-sm opacity-80">Giải pháp số hóa cho doanh nghiệp hiện đại</p>
          </div>
        </div><!-- Decorative circles -->
        <div class="absolute top-10 left-10 w-32 h-32 bg-blue-400 rounded-full opacity-10 blur-3xl"></div>
        <div class="absolute bottom-20 right-10 w-40 h-40 bg-cyan-400 rounded-full opacity-10 blur-3xl"></div>
      </div><!-- Right Side - Login Form -->
      <div class="lg:w-1/2 flex items-center justify-center p-8" style="background: linear-gradient(180deg, #f1f5f9 0%, #e2e8f0 100%);">
        <div class="w-full max-w-md"><!-- Login Card -->
          <div class="glass-effect rounded-2xl shadow-2xl p-8 border border-gray-100"><!-- Login Icon -->
            <div class="flex justify-center mb-6">
              <div class="w-16 h-16 rounded-2xl flex items-center justify-center shadow-lg" style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewbox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              </div>
            </div><!-- Title -->
            <h1 id="login-title" class="text-xl font-bold text-center mb-8 tracking-wider" style="color: #1e3a8a;">ĐĂNG NHẬP VÀO TÀI KHOẢN</h1><!-- Login Form -->
            <form id="login-form"
              class="space-y-5"
              method="POST"
              action="login_process.php"><!-- Username Field -->
              <div><label id="username-label" for="username" class="block text-sm font-medium mb-2" style="color: #334155;">Tên đăng nhập</label>
                <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewbox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg></span> <input type="text" id="username" name="taikhoan" class="input-field w-full pl-12 pr-4 py-3 border rounded-xl focus:outline-none focus:border-blue-500" style="border-color: #cbd5e1; background: #ffffff;" placeholder="Nhập tên đăng nhập">
                </div>
              </div><!-- Password Field - DEMO ONLY -->
              <div><label id="password-label" for="password" class="block text-sm font-medium mb-2" style="color: #334155;">Mật khẩu</label>
                <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewbox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg></span> <input type="password" id="password" name="matkhau" class="input-field w-full pl-12 pr-12 py-3 border rounded-xl focus:outline-none focus:border-blue-500" style="border-color: #cbd5e1; background: #ffffff;" placeholder="Nhập mật khẩu"> <button type="button" id="toggle-password" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" id="eye-icon" fill="none" stroke="currentColor" viewbox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg></button>
                </div>
              </div><!-- Remember & Forgot -->
              <div class="flex items-center justify-between"> </label> <a href="#" id="forgot-link" class="text-sm font-medium hover:underline transition-colors" style="color: #2563eb;"></a>
              </div><!-- Login Button --> <button type="submit" id="login-btn" class="btn-login w-full py-3.5 rounded-xl font-bold tracking-wider shadow-lg" style="color: #ffffff;"> ĐĂNG NHẬP </button> <!-- Demo Notice -->
            </form><!-- Divider -->


          </div>
    </main>
  </div>
  <script>
    const defaultConfig = {
      system_title: 'Hệ thống quản lý kho',
      login_title: 'ĐĂNG NHẬP VÀO TÀI KHOẢN',
      username_label: 'Tên đăng nhập',
      password_label: 'Mật khẩu',
      remember_text: 'Ghi nhớ tôi',
      forgot_text: 'Quên mật khẩu?',
      button_text: 'ĐĂNG NHẬP',
      primary_color: '#1e3a8a',
      secondary_color: '#f1f5f9',
      text_color: '#334155',
      accent_color: '#2563eb',
      background_color: '#ffffff',
      font_family: 'Exo 2',
      font_size: 16
    };

    let config = {
      ...defaultConfig
    };

    async function onConfigChange(cfg) {
      config = {
        ...defaultConfig,
        ...cfg
      };

      const fontFamily = config.font_family || defaultConfig.font_family;
      const baseFontStack = 'sans-serif';
      const fontSize = config.font_size || defaultConfig.font_size;

      // Update text content
      document.getElementById('system-title').textContent = config.system_title || defaultConfig.system_title;
      document.getElementById('login-title').textContent = config.login_title || defaultConfig.login_title;
      document.getElementById('username-label').textContent = config.username_label || defaultConfig.username_label;
      document.getElementById('password-label').textContent = config.password_label || defaultConfig.password_label;
      document.getElementById('remember-text').textContent = config.remember_text || defaultConfig.remember_text;
      document.getElementById('forgot-link').textContent = config.forgot_text || defaultConfig.forgot_text;
      document.getElementById('login-btn').textContent = config.button_text || defaultConfig.button_text;

      // Update colors
      const primaryColor = config.primary_color || defaultConfig.primary_color;
      const secondaryColor = config.secondary_color || defaultConfig.secondary_color;
      const textColor = config.text_color || defaultConfig.text_color;
      const accentColor = config.accent_color || defaultConfig.accent_color;
      const bgColor = config.background_color || defaultConfig.background_color;

      document.getElementById('login-title').style.color = primaryColor;
      document.getElementById('username-label').style.color = textColor;
      document.getElementById('password-label').style.color = textColor;
      document.getElementById('forgot-link').style.color = accentColor;

      // Update fonts
      document.body.style.fontFamily = `${fontFamily}, ${baseFontStack}`;
      document.getElementById('login-title').style.fontSize = `${fontSize * 1.25}px`;
      document.getElementById('system-title').style.fontFamily = `${fontFamily}, ${baseFontStack}`;
    }

    function mapToCapabilities(cfg) {
      return {
        recolorables: [{
            get: () => cfg.background_color || defaultConfig.background_color,
            set: (value) => {
              cfg.background_color = value;
              window.elementSdk.setConfig({
                background_color: value
              });
            }
          },
          {
            get: () => cfg.secondary_color || defaultConfig.secondary_color,
            set: (value) => {
              cfg.secondary_color = value;
              window.elementSdk.setConfig({
                secondary_color: value
              });
            }
          },
          {
            get: () => cfg.text_color || defaultConfig.text_color,
            set: (value) => {
              cfg.text_color = value;
              window.elementSdk.setConfig({
                text_color: value
              });
            }
          },
          {
            get: () => cfg.primary_color || defaultConfig.primary_color,
            set: (value) => {
              cfg.primary_color = value;
              window.elementSdk.setConfig({
                primary_color: value
              });
            }
          },
          {
            get: () => cfg.accent_color || defaultConfig.accent_color,
            set: (value) => {
              cfg.accent_color = value;
              window.elementSdk.setConfig({
                accent_color: value
              });
            }
          }
        ],
        borderables: [],
        fontEditable: {
          get: () => cfg.font_family || defaultConfig.font_family,
          set: (value) => {
            cfg.font_family = value;
            window.elementSdk.setConfig({
              font_family: value
            });
          }
        },
        fontSizeable: {
          get: () => cfg.font_size || defaultConfig.font_size,
          set: (value) => {
            cfg.font_size = value;
            window.elementSdk.setConfig({
              font_size: value
            });
          }
        }
      };
    }

    function mapToEditPanelValues(cfg) {
      return new Map([
        ['system_title', cfg.system_title || defaultConfig.system_title],
        ['login_title', cfg.login_title || defaultConfig.login_title],
        ['username_label', cfg.username_label || defaultConfig.username_label],
        ['password_label', cfg.password_label || defaultConfig.password_label],
        ['remember_text', cfg.remember_text || defaultConfig.remember_text],
        ['forgot_text', cfg.forgot_text || defaultConfig.forgot_text],
        ['button_text', cfg.button_text || defaultConfig.button_text]
      ]);
    }

    // Initialize Element SDK
    if (window.elementSdk) {
      window.elementSdk.init({
        defaultConfig,
        onConfigChange,
        mapToCapabilities,
        mapToEditPanelValues
      });
    }

    // Toggle password visibility
    document.getElementById('toggle-password').addEventListener('click', function() {
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eye-icon');

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon.innerHTML = `
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
        `;
      } else {
        passwordInput.type = 'password';
        eyeIcon.innerHTML = `
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        `;
      }
    });
  </script>
  <script>
    (function() {
      function c() {
        var b = a.contentDocument || a.contentWindow.document;
        if (b) {
          var d = b.createElement('script');
          d.innerHTML = "window.__CF$cv$params={r:'9bb07fa7672704ac',t:'MTc2NzkyNTY3OS4wMDAwMDA='};var a=document.createElement('script');a.nonce='';a.src='/cdn-cgi/challenge-platform/scripts/jsd/main.js';document.getElementsByTagName('head')[0].appendChild(a);";
          b.getElementsByTagName('head')[0].appendChild(d)
        }
      }
      if (document.body) {
        var a = document.createElement('iframe');
        a.height = 1;
        a.width = 1;
        a.style.position = 'absolute';
        a.style.top = 0;
        a.style.left = 0;
        a.style.border = 'none';
        a.style.visibility = 'hidden';
        document.body.appendChild(a);
        if ('loading' !== document.readyState) c();
        else if (window.addEventListener) document.addEventListener('DOMContentLoaded', c);
        else {
          var e = document.onreadystatechange || function() {};
          document.onreadystatechange = function(b) {
            e(b);
            'loading' !== document.readyState && (document.onreadystatechange = e, c())
          }
        }
      }
    })();
  </script>
</body>

</html>