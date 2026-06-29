<style>
    .sticky-nav {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 999;
        width: 100%;
        transition: padding 0.3s ease;
        overflow: hidden; /* 防止任何内部溢出撑大视口 */
    }
    .sticky-nav .logo {
        transition: all .3s ease-out 0s;
        max-height: 3rem; /* 12 => 3rem */
        width: auto;
    }
    .sticky-nav nav a {
        font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Ubuntu, Helvetica Neue, Helvetica, Arial, PingFang SC, Hiragino Sans GB, Microsoft YaHei UI, Microsoft YaHei, Source Han Sans CN, sans-serif;
        color: #262626;
        position: relative;
        transition: all .3s ease-out 0s;
        white-space: nowrap; /* 防止文字折行，但需要父容器控制溢出 */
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
    /* 下拉菜单（PC端hover） */
    .group:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
    }
    .dropdown-menu {
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }
    /* 移动端：导航菜单全屏下拉样式 */
    #main-nav {
        transition: all 0.3s ease;
    }
    #main-nav.mobile-open {
        display: flex !important;
        flex-direction: column;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: white;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        padding: 1rem;
        border-top: 1px solid #e5e7eb;
        overflow-x: hidden; /* 防止内部溢出 */
    }
    /* 移动端下拉菜单点击展开 */
    .dropdown-mobile-toggle.active + .dropdown-menu,
    .dropdown-mobile-toggle.active ~ .dropdown-menu {
        opacity: 1 !important;
        visibility: visible !important;
        position: static !important;
        box-shadow: none !important;
        margin-top: 0 !important;
        padding-left: 1rem;
    }
    /* 确保移动端导航内部链接换行正常 */
    @media (max-width: 767px) {
        #main-nav a {
            white-space: normal;
            word-break: break-word;
        }
    }
</style>

<header class="sticky-nav bg-white shadow-sm py-3 px-4 md:px-8" id="site-header">
    <div class="container mx-auto flex justify-between items-center min-w-0">
        <!-- Logo -->
        <div class="flex items-center flex-shrink-0 min-w-0">
            <a href="/#" title="轻如云开放平台 - 首页" class="flex-shrink-0">
                <img src="{{ asset('static/tailwind/images/logo.png') }}" alt="@lang('轻如云系统')" class="logo h-12 w-auto" />
            </a>
        </div>

        <!-- 导航菜单（移动端默认隐藏，桌面 flex） -->
        <nav id="main-nav" class="hidden md:flex flex-col md:flex-row items-stretch md:items-center space-y-2 md:space-y-0 md:space-x-1 lg:space-x-6 min-w-0">
            <a href="/#" data-uuid="index" class="px-3 py-2 text-sm md:text-base {{ empty($curPage) || $curPage=='home' ? 'active-menu' : '' }}">首页</a>
            <a href="/market/#" data-uuid="app-store" class="px-3 py-2 text-sm md:text-base {{ $curPage=='market' ? 'active-menu' : '' }}">应用市场</a>

            <!-- 解决方案下拉 -->
            <div class="relative group">
                <a href="javascript:void(0);" data-uuid="service-store" class="px-3 py-2 text-sm md:text-base flex items-center dropdown-mobile-toggle">
                    解决方案
                    <i class="fas fa-angle-down ml-1"></i>
                </a>
                <div class="dropdown-menu relative md:absolute left-0 mt-0 md:mt-6 w-full md:w-60 bg-white shadow-lg rounded-md">
                    <a href="https://v3.whotalk.com.cn/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">社交IM即时通讯系统</a>
                    <a href="https://demo.gxswa.com/login/6" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">智慧健康管理系统</a>
                    <a href="https://demo.gxswa.com/login/2" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">智能化集成系统</a>
                    <a href="https://demo.gxswa.com/login/11" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">供应链电商系统</a>
                    <a href="https://demo.gxswa.com/login/18" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">AI智能体集成系统</a>
                    <a href="https://demo.gxswa.com/login/4" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">知识付费云点播系统</a>
                    <a href="/website/app/swa_account.html" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">轻记账-多人协同记账系统</a>
                </div>
            </div>

            <!-- 集团官网下拉（仅桌面 ≥1280px 显示） -->
            <div class="relative group hidden xl:block">
                <a href="javascript:void(0)" data-uuid="website" class="px-3 py-2 text-sm md:text-base flex items-center">
                    集团官网
                    <i class="fas fa-angle-down ml-1"></i>
                </a>
                <div class="dropdown-menu absolute left-0 mt-6 w-60 bg-white shadow-lg rounded-md">
                    <a href="https://www.gxit.org/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西神蛙网络科技有限公司</a>
                    <a href="https://binglan.gghs.cc/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西冰蓝科技有限公司</a>
                    <a href="https://www.yingxiaogx.com/" target="_blank" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">广西慧云物联网科技有限公司</a>
                </div>
            </div>

            <a href="/#download" data-uuid="free-download" class="px-3 py-2 text-sm md:text-base">免费下载</a>
            <a href="https://www.yuque.com/shenwa/qingru" data-uuid="featured" target="_blank" class="px-3 py-2 text-sm md:text-base">文档</a>
            <!-- 社区链接（仅桌面 ≥1280px 显示） -->
            <a href="https://bbs.qingruyun.com/forum.php" data-uuid="featured" class="px-3 py-2 text-sm md:text-base hidden xl:inline">社区</a>

            <!-- 用户头像 -->
            <div class="ml-0 md:ml-2 relative group">
                @if($_W['uid']>0)
                    <a href="/console/user/profile">
                        <img src="{{ globalMedia($_W['user']['avatar']) }}" alt="{{ $_W['user']['username'] }}" class="w-8 h-8 rounded-full object-cover" />
                    </a>
                    <div class="dropdown-menu absolute right-0 mt-6 w-60 bg-white shadow-lg rounded-md">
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

        <!-- 移动端汉堡按钮（使用 ☰ 字符，确保在任何环境下都能显示） -->
        <button id="mobile-menu-toggle" class="md:hidden text-gray-600 focus:outline-none text-2xl leading-none flex-shrink-0" aria-label="菜单">
            ☰
        </button>
    </div>
</header>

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

            function toggleNav() {
                if (window.innerWidth < 768) {
                    nav.classList.toggle('hidden');
                    if (!nav.classList.contains('hidden')) {
                        nav.classList.add('mobile-open');
                    } else {
                        nav.classList.remove('mobile-open');
                    }
                }
            }

            toggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                toggleNav();
            });

            nav.addEventListener('click', function(e) {
                var target = e.target.closest('a');
                if (target && !target.classList.contains('dropdown-mobile-toggle')) {
                    if (window.innerWidth < 768 && !nav.classList.contains('hidden')) {
                        nav.classList.add('hidden');
                        nav.classList.remove('mobile-open');
                    }
                }
            });

            document.addEventListener('click', function(e) {
                if (window.innerWidth < 768 && !nav.classList.contains('hidden')) {
                    if (!nav.contains(e.target) && e.target !== toggleBtn && !toggleBtn.contains(e.target)) {
                        nav.classList.add('hidden');
                        nav.classList.remove('mobile-open');
                    }
                }
            });

            var toggles = document.querySelectorAll('.dropdown-mobile-toggle');
            toggles.forEach(function(toggle) {
                toggle.addEventListener('click', function(e) {
                    if (window.innerWidth < 768) {
                        e.preventDefault();
                        var parent = toggle.closest('.group');
                        var dropdown = parent.querySelector('.dropdown-menu');
                        if (dropdown) {
                            var isVisible = dropdown.style.opacity === '1';
                            dropdown.style.opacity = isVisible ? '0' : '1';
                            dropdown.style.visibility = isVisible ? 'hidden' : 'visible';
                            if (!isVisible) {
                                dropdown.style.position = 'static';
                                dropdown.style.boxShadow = 'none';
                                dropdown.style.marginTop = '0';
                            } else {
                                dropdown.style.position = '';
                                dropdown.style.boxShadow = '';
                                dropdown.style.marginTop = '';
                            }
                        }
                    }
                });
            });

            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    nav.classList.remove('mobile-open');
                    nav.classList.remove('hidden');
                    document.querySelectorAll('.dropdown-menu').forEach(function(el) {
                        el.style.opacity = '';
                        el.style.visibility = '';
                        el.style.position = '';
                        el.style.boxShadow = '';
                        el.style.marginTop = '';
                    });
                } else {
                    if (!nav.classList.contains('hidden') && !nav.classList.contains('mobile-open')) {
                        nav.classList.add('hidden');
                    }
                }
            });

            var header = document.getElementById('site-header');
            var logo = header.querySelector('.logo');
            window.addEventListener('scroll', function() {
                var scrollTop = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
                if (scrollTop > 0) {
                    if (!header.classList.contains('fixed')) {
                        header.classList.add('fixed');
                        if (logo) {
                            logo.classList.add('h-10');
                            logo.classList.remove('h-12');
                        }
                        header.style.paddingTop = '8px';
                        header.style.paddingBottom = '8px';
                    }
                } else {
                    if (header.classList.contains('fixed')) {
                        header.classList.remove('fixed');
                        if (logo) {
                            logo.classList.add('h-12');
                            logo.classList.remove('h-10');
                        }
                        header.style.paddingTop = '';
                        header.style.paddingBottom = '';
                    }
                }
            });
        }
    })();
</script>