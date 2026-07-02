<style>
    .sticky-nav {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 999;
        width: 100%;
    }
    .sticky-nav, .sticky-nav .logo {
        transition: all .3s ease-out 0s;
    }
    .sticky-nav nav a {
        font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Ubuntu, Helvetica Neue, Helvetica, Arial, PingFang SC, Hiragino Sans GB, Microsoft YaHei UI, Microsoft YaHei, Source Han Sans CN, sans-serif;
        color: #262626;
        position: relative;
        transition: all .3s ease-out 0s;
    }
    .sticky-nav nav a:after {
        content: '';
        height: 0;
        transition: all .3s ease-out 0s;
        opacity: 0;
    }
    .active-menu, .sticky-nav nav a:hover {
        color: #3690C4 !important;
        font-weight: 600;
    }
    .active-menu::after {
        content: '';
        position: absolute;
        bottom: -16px;
        left: 0;
        width: 100%;
        height: 3px !important;
        background-color: #3690C4;
        opacity: 1 !important;
    }
    .sticky-nav.fixed nav a:after {
        bottom: -12px !important;
    }

    /* 下拉菜单 PC 端 hover */
    .group:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
    }
    .dropdown-menu {
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    /* 移动端菜单展开样式 */
    #main-nav.mobile-open {
        display: flex !important;
        flex-direction: column;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: white;
        padding: 1rem;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        border-top: 1px solid #e5e7eb;
        max-height: calc(100vh - 70px);
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        z-index: 1000;
        gap: 0.25rem;
    }
    /* 移动端菜单项纵向排列，字体调大 */
    #main-nav.mobile-open > * {
        width: 100%;
        margin: 0.15rem 0;
    }
    #main-nav.mobile-open a {
        font-size: 1rem; /* 16px，比之前大 */
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
        display: block;
    }
    #main-nav.mobile-open a i.fa-angle-down {
        transition: transform 0.3s ease;
        margin-left: 0.25rem;
    }
    #main-nav.mobile-open a i.fa-angle-down.rotated {
        transform: rotate(180deg);
    }

    /* 移动端下拉菜单：默认隐藏，点击展开 */
    #main-nav.mobile-open .dropdown-menu {
        display: none;
        position: static;
        box-shadow: none;
        width: 100%;
        padding-left: 1.5rem;
        margin-top: 0.25rem;
        background: #f9fafb;
        border-radius: 0.375rem;
        opacity: 1;
        visibility: visible;
        transition: none;
    }
    #main-nav.mobile-open .dropdown-menu.open {
        display: block;
    }
    #main-nav.mobile-open .dropdown-menu a {
        font-size: 0.95rem;
        padding: 0.4rem 0.75rem;
        color: #374151;
    }
    #main-nav.mobile-open .dropdown-menu a:hover {
        background: #e5e7eb;
    }

    /* 触摸高亮优化 */
    #main-nav.mobile-open a:active {
        background: #f3f4f6;
    }

    @media screen and (max-width: 768px) {
        .sticky-nav.fixed nav a:after, .active-menu::after{
            bottom: -4px !important;
        }
    }
</style>

<script>
    (function() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }

        function init() {
            var toggleBtn = document.getElementById('mobile-menu-toggle');
            var nav = document.getElementById('main-nav');
            if (!toggleBtn || !nav) return;

            // 获取所有带下拉菜单的一级链接（移动端点击切换）
            var dropdownToggles = nav.querySelectorAll('.mobile-dropdown-toggle');

            // 切换主菜单
            function toggleMainMenu() {
                if (window.innerWidth < 768) {
                    nav.classList.toggle('hidden');
                    if (!nav.classList.contains('hidden')) {
                        nav.classList.add('mobile-open');
                    } else {
                        nav.classList.remove('mobile-open');
                        // 同时折叠所有子菜单
                        closeAllSubMenus();
                    }
                }
            }

            // 关闭整个菜单
            function closeMainMenu() {
                if (window.innerWidth < 768 && !nav.classList.contains('hidden')) {
                    nav.classList.add('hidden');
                    nav.classList.remove('mobile-open');
                    closeAllSubMenus();
                }
            }

            // 折叠所有子菜单
            function closeAllSubMenus() {
                dropdownToggles.forEach(function(toggle) {
                    var parent = toggle.closest('.group');
                    if (parent) {
                        var dropdown = parent.querySelector('.dropdown-menu');
                        if (dropdown) {
                            dropdown.classList.remove('open');
                        }
                        var icon = toggle.querySelector('.fa-angle-down');
                        if (icon) {
                            icon.classList.remove('rotated');
                        }
                    }
                });
            }

            // 切换单个子菜单（仅移动端）
            function toggleSubMenu(toggle, e) {
                if (window.innerWidth >= 768) return; // PC 端不处理点击，维持 hover

                e.preventDefault();
                var parent = toggle.closest('.group');
                if (!parent) return;
                var dropdown = parent.querySelector('.dropdown-menu');
                var icon = toggle.querySelector('.fa-angle-down');

                if (dropdown) {
                    // 切换当前子菜单
                    var isOpen = dropdown.classList.contains('open');
                    // 先关闭所有其他子菜单（可选，提升体验）
                    dropdownToggles.forEach(function(otherToggle) {
                        if (otherToggle !== toggle) {
                            var otherParent = otherToggle.closest('.group');
                            if (otherParent) {
                                var otherDropdown = otherParent.querySelector('.dropdown-menu');
                                if (otherDropdown) {
                                    otherDropdown.classList.remove('open');
                                }
                                var otherIcon = otherToggle.querySelector('.fa-angle-down');
                                if (otherIcon) {
                                    otherIcon.classList.remove('rotated');
                                }
                            }
                        }
                    });
                    // 切换当前
                    if (isOpen) {
                        dropdown.classList.remove('open');
                        if (icon) icon.classList.remove('rotated');
                    } else {
                        dropdown.classList.add('open');
                        if (icon) icon.classList.add('rotated');
                    }
                }
            }

            // 绑定移动端子菜单点击事件
            dropdownToggles.forEach(function(toggle) {
                toggle.addEventListener('click', function(e) {
                    toggleSubMenu(this, e);
                });
            });

            // 汉堡按钮点击
            toggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                toggleMainMenu();
            });

            // 点击导航内链接（非下拉切换）关闭整个菜单
            nav.addEventListener('click', function(e) {
                var target = e.target.closest('a');
                if (!target) return;
                // 如果点击的是子菜单内的链接，也关闭整个菜单（但保留子菜单切换行为已处理）
                // 但注意：如果点击的是 .mobile-dropdown-toggle，事件已被上面捕获，不重复处理
                if (target.classList.contains('mobile-dropdown-toggle')) {
                    // 由上面处理
                    return;
                }
                // 其他链接：关闭整个菜单
                closeMainMenu();
            });

            // 点击页面其他区域关闭菜单
            document.addEventListener('click', function(e) {
                if (window.innerWidth < 768 && !nav.classList.contains('hidden')) {
                    var isToggle = toggleBtn.contains(e.target);
                    var isNav = nav.contains(e.target);
                    if (!isToggle && !isNav) {
                        closeMainMenu();
                    }
                }
            });

            // 窗口尺寸变化时重置
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    nav.classList.remove('mobile-open');
                    nav.classList.remove('hidden');
                    closeAllSubMenus();
                } else {
                    // 确保菜单默认隐藏（除非用户打开）
                    if (!nav.classList.contains('hidden') && !nav.classList.contains('mobile-open')) {
                        nav.classList.add('hidden');
                    }
                }
            });

            // 滚动时自动关闭
            window.addEventListener('scroll', function() {
                if (window.innerWidth < 768 && !nav.classList.contains('hidden')) {
                    closeMainMenu();
                }
            });
        }
    })();
</script>

<header class="sticky-nav bg-white shadow-sm py-3 px-4 md:px-8" id="site-header">
    <div class="container mx-auto flex justify-between items-center">
        <!-- 顶部左侧Logo -->
        <div class="flex items-center">
            <a href="/#" title="轻如云开放平台 - 首页">
                <img src="{{ asset('static/tailwind/images/logo.png') }}" alt="@lang('轻如云系统')" class="h-12 w-auto logo" />
            </a>
        </div>

        <!-- 顶部右侧导航菜单（PC 端显示，移动端隐藏） -->
        <nav id="main-nav" class="hidden md:flex items-center space-x-1 md:space-x-6">
            <a href="/#" data-uuid="index" class="px-3 py-2 text-sm md:text-base {{ empty($curPage) || $curPage=='home' ? 'active-menu' : '' }}">
                首页
            </a>
            <a href="/market/#" data-uuid="app-store" class="px-3 py-2 text-sm md:text-base {{ $curPage=='market' ? 'active-menu' : '' }}">
                应用市场
            </a>
            <div class="relative group">
                <a href="javascript:void(0);" data-uuid="service-store" class="px-3 py-2 text-sm md:text-base flex items-center mobile-dropdown-toggle">
                    解决方案
                    <i class="fas fa-angle-down ml-1"></i>
                </a>
                <!-- 下拉菜单 -->
                <div class="dropdown-menu absolute left-0 mt-6 w-60 bg-white shadow-lg rounded-md">
                    <a href="https://v3.whotalk.com.cn/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">社交IM即时通讯系统</a>
                    <a href="https://demo.gxswa.com/login/6" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">智慧健康管理系统</a>
                    <a href="https://demo.gxswa.com/login/2" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">智能化集成系统</a>
                    <a href="https://demo.gxswa.com/login/11" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">供应链电商系统</a>
                    <a href="https://demo.gxswa.com/login/18" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">AI智能体集成系统</a>
                    <a href="https://demo.gxswa.com/login/4" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">知识付费云点播系统</a>
                    <a href="/website/app/swa_account.html" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">轻记账-多人协同记账系统</a>
                </div>
            </div>
            <div class="relative group">
                <a href="javascript:void(0)" data-uuid="website" class="px-3 py-2 text-sm md:text-base flex items-center mobile-dropdown-toggle">
                    集团官网
                    <i class="fas fa-angle-down ml-1"></i>
                </a>
                <!-- 下拉菜单 -->
                <div class="dropdown-menu absolute left-0 mt-6 w-60 bg-white shadow-lg rounded-md">
                    <a href="https://www.gxit.org/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西神蛙网络科技有限公司</a>
                    <a href="https://binglan.gghs.cc/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西冰蓝科技有限公司</a>
                    <a href="https://www.yingxiaogx.com/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西慧云物联网科技有限公司</a>
                </div>
            </div>
            <a href="/#download" data-uuid="free-download" class="px-3 py-2 text-sm md:text-base">
                免费下载
            </a>
            <a href="https://www.yuque.com/shenwa/qingru" data-uuid="featured" target="_blank" class="px-3 py-2 text-sm md:text-base">
                文档
            </a>
            <a href="https://bbs.qingruyun.com/forum.php" data-uuid="featured" class="px-3 py-2 text-sm md:text-base">
                社区
            </a>
            <div class="ml-2 relative group">
                @if($_W['uid']>0)
                    <a href="/console/user/profile">
                        <img src="{{ globalMedia($_W['user']['avatar']) }}" alt="{{ $_W['user']['username'] }}" class="w-8 h-8 rounded-full object-cover" />
                    </a>
                    <!-- 下拉菜单 -->
                    <div class="dropdown-menu absolute left-[-50px] mt-6 w-60 bg-white shadow-lg rounded-md">
                        <a href="/console" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">@lang('控制台')</a>
                        <a href="/console/user/profile" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">@lang('账户管理')</a>
                        <hr />
                        <a href="javascript:Core.logout()" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">@lang('logout')</a>
                    </div>
                @else
                    <a href="/console/user/profile">
                        <img src="{{ asset('static/tailwind/images/avatar.png') }}" alt="@lang('登录')" class="w-8 h-8 rounded-full object-cover" />
                    </a>
                @endif
            </div>
        </nav>

        <!-- 移动端汉堡按钮 -->
        <button id="mobile-menu-toggle" class="md:hidden text-gray-600 focus:outline-none text-2xl" aria-label="菜单">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>
