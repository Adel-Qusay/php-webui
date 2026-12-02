(function () {
    'use strict';

    var STORAGE_KEY = 'phpwebui-site-lang';

    var TRANSLATIONS = {
        en: {
            'meta.title': 'PHP WebUI — Self-hosted AI chat for small teams',
            'meta.description': 'A lightweight, self-hosted AI chat UI built with PHP, FlightPHP, SQLite, and Bootstrap 5. Multi-provider, RAG knowledge bases, guest access, and full admin controls.',
            'a11y.skip': 'Skip to content',
            'nav.features': 'Features',
            'nav.screenshots': 'Screenshots',
            'nav.install': 'Install',
            'nav.docs': 'Docs',
            'nav.github': 'GitHub',
            'hero.badge': 'Self-hosted AI chat · PHP + SQLite',
            'hero.title': 'Your own AI workspace, on your own server.',
            'hero.lead': 'A lightweight chat UI for small companies and organizations. Bring your own API keys or local models, add knowledge bases, invite your team, and stay in control of the data.',
            'hero.ctaGithub': 'View on GitHub',
            'hero.ctaInstall': 'Install in minutes',
            'hero.meta1': 'PHP 8.1+ · SQLite',
            'hero.meta2': 'No cloud lock-in',
            'hero.meta3': 'MIT licensed',
            'screenshots.eyebrow': 'Screenshots',
            'screenshots.title': 'A focused interface, in your language.',
            'screenshots.lead': 'Dark and light themes, full RTL support for Arabic, streaming answers, and a clean admin panel.',
            'shot.home': 'Home — dark',
            'shot.chatStart': 'Streaming chat',
            'shot.lightHome': 'Light theme',
            'shot.settings': 'Settings',
            'shot.rtlHome': 'Arabic UI (RTL)',
            'shot.chatEnd': 'Answers & sources',
            'gallery.tipTitle': 'Click any screenshot',
            'gallery.tipBody': 'Open a larger preview to see the interface details.',
            'gallery.preview': 'Preview',
            'features.eyebrow': 'Features',
            'features.title': "Everything a small team needs, nothing it doesn't.",
            'features.lead': 'Built to stay small: no Node build step, no external database, and no vendor lock-in.',
            'feature.1.title': 'Streaming chat & modes',
            'feature.1.desc': 'Server-sent events, Markdown, code highlighting, attachments, private chats, and configurable modes for different tasks.',
            'feature.2.title': 'Knowledge bases & RAG',
            'feature.2.desc': 'SQLite FTS5 plus hybrid retrieval, OCR for scanned PDFs and images, cited sources, and an optional strict mode.',
            'feature.3.title': 'Any provider, including local',
            'feature.3.desc': 'OpenAI, Gemini, Claude, DeepSeek, or any OpenAI-compatible endpoint such as Ollama and LM Studio.',
            'feature.4.title': 'Admin without the clutter',
            'feature.4.desc': 'Five clear settings sections, per-language appearance, branding, user roles, quotas, and announcements.',
            'feature.5.title': 'Guest access & quotas',
            'feature.5.desc': 'Let visitors try the assistant under a daily message quota, with separate audience targeting for announcements.',
            'feature.6.title': 'Security first',
            'feature.6.desc': 'Encrypted provider keys, CSRF protection, rate limiting, SSRF allowlists, CSP headers, and a public/ document root.',
            'install.eyebrow': 'Quick start',
            'install.title': 'Up and running in a few minutes.',
            'install.lead': 'All you need is PHP 8.1+, Composer, and a writable storage directory.',
            'install.step1.title': 'Get the code',
            'install.step1.desc': 'Clone the repository or download the latest release.',
            'install.step2.title': 'Install dependencies',
            'install.step2.desc': 'Only PHP packages are required — there is no npm build step.',
            'install.step3.title': 'Configure the environment',
            'install.step3.desc': 'Copy the example file. Defaults work out of the box; the database and encryption key are created on first run.',
            'install.step4.title': 'Run locally',
            'install.step4.desc': 'Open the app, create the first account, then add a provider key.',
            'install.step5.title': 'First-run setup',
            'install.step5.desc': 'The first account becomes the administrator. Add your API key under AI providers, then map modes to models.',
            'install.req.title': 'Requirements',
            'req.php': 'PHP 8.1 or newer',
            'req.ext': 'PDO SQLite, mbstring, curl, OpenSSL, fileinfo',
            'req.composer': 'Composer',
            'req.web': 'Nginx or Apache — document root',
            'notice.title': 'This page is not the app',
            'notice.body': 'GitHub Pages only serves static files and cannot run PHP. Deploy PHP WebUI on any PHP 8.1+ host, VPS, or container.',
            'install.repoCta': 'Open the repository',
            'install.docsCta': 'Read the full documentation',
            'footer.tagline': 'A lightweight self-hosted AI chat UI for small companies and organizations.',
            'footer.built': 'This site is a static project page. The application runs on your own PHP server.',
            'footer.links': 'Links',
            'footer.repo': 'Repository',
            'footer.issues': 'Issues',
            'footer.docs': 'Documentation',
            'footer.license': 'MIT License',
            'footer.creditTitle': 'Credits',
            'footer.creditBody': 'Designed and built for small teams that want to keep control of their AI stack.',
            'footer.madeWith': 'Made with PHP, FlightPHP, SQLite & Bootstrap 5.'
        },
        ar: {
            'meta.title': 'PHP WebUI — دردشة ذكاء اصطناعي مستضافة ذاتيًا للفرق الصغيرة',
            'meta.description': 'واجهة دردشة ذكاء اصطناعي خفيفة ومستضافة ذاتيًا مبنية بـ PHP وFlightPHP وSQLite وBootstrap 5. مزوّدون متعددون، قواعد معرفة RAG، وصول الزوار، وإدارة كاملة.',
            'a11y.skip': 'تخطَّ إلى المحتوى',
            'nav.features': 'المزايا',
            'nav.screenshots': 'لقطات الشاشة',
            'nav.install': 'التثبيت',
            'nav.docs': 'التوثيق',
            'nav.github': 'GitHub',
            'hero.badge': 'دردشة ذكاء اصطناعي مستضافة ذاتيًا · PHP + SQLite',
            'hero.title': 'مساحة عملك الخاصة للذكاء الاصطناعي، على خادمك.',
            'hero.lead': 'واجهة دردشة خفيفة للشركات الصغيرة والمؤسسات. استخدم مفاتيح API الخاصة بك أو النماذج المحلية، وأضف قواعد معرفة، وادعُ فريقك، واحتفظ بالتحكم الكامل في بياناتك.',
            'hero.ctaGithub': 'عرض على GitHub',
            'hero.ctaInstall': 'التثبيت في دقائق',
            'hero.meta1': 'PHP 8.1+ · SQLite',
            'hero.meta2': 'بلا احتكار سحابي',
            'hero.meta3': 'رخصة MIT',
            'screenshots.eyebrow': 'لقطات الشاشة',
            'screenshots.title': 'واجهة مركّزة، بلغتك.',
            'screenshots.lead': 'ثيم داكن وفاتح، دعم كامل للعربية RTL، ردود متدفقة، ولوحة إدارة نظيفة.',
            'shot.home': 'الرئيسية — داكن',
            'shot.chatStart': 'دردشة متدفقة',
            'shot.lightHome': 'الثيم الفاتح',
            'shot.settings': 'الإعدادات',
            'shot.rtlHome': 'الواجهة العربية (RTL)',
            'shot.chatEnd': 'الإجابات والمصادر',
            'gallery.tipTitle': 'اضغط أي لقطة',
            'gallery.tipBody': 'افتح معاينة أكبر لرؤية تفاصيل الواجهة.',
            'gallery.preview': 'معاينة',
            'features.eyebrow': 'المزايا',
            'features.title': 'كل ما يحتاجه فريق صغير، دون زوائد.',
            'features.lead': 'مصمم ليبقى خفيفًا: بلا خطوة بناء Node، وبلا قاعدة بيانات خارجية، وبلا ارتباط بمزوّد واحد.',
            'feature.1.title': 'دردشة متدفقة وأوضاع',
            'feature.1.desc': 'بث عبر SSE، Markdown، تلوين الأكواد، مرفقات، محادثات خاصة، وأوضاع قابلة للضبط لمهام مختلفة.',
            'feature.2.title': 'قواعد معرفة وRAG',
            'feature.2.desc': 'بحث SQLite FTS5 مع استرجاع هجين، OCR للمستندات الممسوحة والصور، مصادر مستشهد بها، ووضع صارم اختياري.',
            'feature.3.title': 'أي مزوّد، بما فيه المحلي',
            'feature.3.desc': 'OpenAI وGemini وClaude وDeepSeek، أو أي نقطة نهاية متوافقة مع OpenAI مثل Ollama وLM Studio.',
            'feature.4.title': 'إدارة بلا تعقيد',
            'feature.4.desc': 'خمسة أقسام إعدادات واضحة، مظهر لكل لغة، علامة تجارية، أدوار مستخدمين، حصص، وإشعارات.',
            'feature.5.title': 'وصول الزوار والحصص',
            'feature.5.desc': 'اسمح للزوار بتجربة المساعد ضمن حصة رسائل يومية، مع استهداف منفصل لجمهور الإشعارات.',
            'feature.6.title': 'الأمان أولًا',
            'feature.6.desc': 'تشفير مفاتيح المزوّدين، حماية CSRF، تحديد المعدل، قوائم SSRF المسموحة، ترويسات CSP، وجذر ويب public/.',
            'install.eyebrow': 'بداية سريعة',
            'install.title': 'جاهز للعمل في دقائق.',
            'install.lead': 'كل ما تحتاجه: PHP 8.1+ وComposer ومجلد storage قابل للكتابة.',
            'install.step1.title': 'احصل على الكود',
            'install.step1.desc': 'استنسخ المستودع أو نزّل أحدث إصدار.',
            'install.step2.title': 'ثبّت الاعتماديات',
            'install.step2.desc': 'حزم PHP فقط — لا توجد خطوة بناء npm.',
            'install.step3.title': 'اضبط البيئة',
            'install.step3.desc': 'انسخ ملف المثال. الإعدادات الافتراضية تعمل مباشرة، وتُنشأ قاعدة البيانات ومفتاح التشفير عند أول تشغيل.',
            'install.step4.title': 'شغّل محليًا',
            'install.step4.desc': 'افتح التطبيق، أنشئ أول حساب، ثم أضف مفتاح المزوّد.',
            'install.step5.title': 'إعداد أول تشغيل',
            'install.step5.desc': 'أول حساب يصبح مديرًا. أضف مفتاح API من مزوّدي الذكاء الاصطناعي، ثم اربط الأوضاع بالنماذج.',
            'install.req.title': 'المتطلبات',
            'req.php': 'PHP 8.1 أو أحدث',
            'req.ext': 'PDO SQLite، mbstring، curl، OpenSSL، fileinfo',
            'req.composer': 'Composer',
            'req.web': 'Nginx أو Apache — جذر المستند',
            'notice.title': 'هذه الصفحة ليست التطبيق',
            'notice.body': 'GitHub Pages يقدّم ملفات ثابتة فقط ولا يشغّل PHP. ثبّت PHP WebUI على أي استضافة PHP 8.1+ أو VPS أو حاوية.',
            'install.repoCta': 'افتح المستودع',
            'install.docsCta': 'اقرأ التوثيق الكامل',
            'footer.tagline': 'واجهة دردشة ذكاء اصطناعي خفيفة ومستضافة ذاتيًا للشركات الصغيرة والمؤسسات.',
            'footer.built': 'هذا الموقع صفحة تعريفية ثابتة. التطبيق يعمل على خادم PHP الخاص بك.',
            'footer.links': 'روابط',
            'footer.repo': 'المستودع',
            'footer.issues': 'المشكلات',
            'footer.docs': 'التوثيق',
            'footer.license': 'رخصة MIT',
            'footer.creditTitle': 'الاعتمادات',
            'footer.creditBody': 'مصمم وبُني للفرق الصغيرة التي تريد الاحتفاظ بالتحكم في بنيتها للذكاء الاصطناعي.',
            'footer.madeWith': 'صُنع بـ PHP وFlightPHP وSQLite وBootstrap 5.'
        }
    };

    function readStoredLanguage() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) === 'ar' ? 'ar' : 'en';
        } catch (error) {
            return 'en';
        }
    }

    function storeLanguage(lang) {
        try {
            window.localStorage.setItem(STORAGE_KEY, lang);
        } catch (error) {
            // Storage can be unavailable in private mode; ignore.
        }
    }

    function currentLanguage() {
        return document.documentElement.getAttribute('lang') === 'ar' ? 'ar' : 'en';
    }

    function applyLanguage(lang) {
        var dir = lang === 'ar' ? 'rtl' : 'ltr';
        var dict = TRANSLATIONS[lang] || TRANSLATIONS.en;

        document.documentElement.setAttribute('lang', lang);
        document.documentElement.setAttribute('dir', dir);
        document.documentElement.setAttribute('data-bs-theme', 'dark');

        document.title = dict['meta.title'];
        var description = document.querySelector('meta[name="description"]');
        if (description) {
            description.setAttribute('content', dict['meta.description']);
        }

        document.querySelectorAll('[data-i18n]').forEach(function (node) {
            var key = node.getAttribute('data-i18n');
            if (key && Object.prototype.hasOwnProperty.call(dict, key)) {
                node.textContent = dict[key];
            }
        });

        var label = document.getElementById('langToggleLabel');
        if (label) {
            label.textContent = lang === 'ar' ? 'English' : 'العربية';
        }

        var toggle = document.getElementById('langToggle');
        if (toggle) {
            toggle.setAttribute('aria-label', lang === 'ar' ? 'Switch to English' : 'Switch to Arabic');
        }

        var bootstrapCss = document.getElementById('bootstrapCssLink');
        if (bootstrapCss) {
            bootstrapCss.setAttribute(
                'href',
                dir === 'rtl'
                    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
                    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'
            );
        }

        storeLanguage(lang);
    }

    function initLanguageToggle() {
        var toggle = document.getElementById('langToggle');
        if (!toggle) {
            return;
        }

        toggle.addEventListener('click', function () {
            var next = currentLanguage() === 'ar' ? 'en' : 'ar';
            applyLanguage(next);
        });
    }

    function initGallery() {
        var modal = document.getElementById('shotModal');
        var image = document.getElementById('shotModalImage');
        var title = document.getElementById('shotModalTitle');
        if (!modal || !image) {
            return;
        }

        modal.addEventListener('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            var src = trigger.getAttribute('data-shot');
            var captionKey = trigger.getAttribute('data-caption-key');
            var dict = TRANSLATIONS[currentLanguage()] || TRANSLATIONS.en;
            var caption = captionKey && dict[captionKey] ? dict[captionKey] : dict['gallery.preview'];

            if (src) {
                image.setAttribute('src', src);
            }
            image.setAttribute('alt', caption);
            if (title) {
                title.textContent = caption;
            }
        });
    }

    function initNavbarCollapse() {
        var nav = document.getElementById('mainNav');
        if (!nav) {
            return;
        }

        nav.querySelectorAll('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.bootstrap && nav.classList.contains('show')) {
                    window.bootstrap.Collapse.getOrCreateInstance(nav).hide();
                }
            });
        });
    }

    function initYear() {
        var year = document.getElementById('footerYear');
        if (year) {
            year.textContent = String(new Date().getFullYear());
        }
    }

    applyLanguage(readStoredLanguage());
    initLanguageToggle();
    initGallery();
    initNavbarCollapse();
    initYear();
})();
