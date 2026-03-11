document.addEventListener('DOMContentLoaded', function() {
    console.log('main.js loaded');

    // Переключение тем
    const themeSelect = document.getElementById('theme-select');
    if (themeSelect) {
        // При загрузке применяем сохранённую тему
        const savedTheme = localStorage.getItem('theme') || 'default';
        themeSelect.value = savedTheme;
        if (savedTheme !== 'default') {
            document.body.classList.add(`theme-${savedTheme}`);
        }

        themeSelect.addEventListener('change', function() {
            const selected = this.value;
            // Удаляем все классы, начинающиеся с 'theme-'
            const classes = document.body.className.split(' ').filter(c => !c.startsWith('theme-'));
            if (selected !== 'default') {
                classes.push(`theme-${selected}`);
            }
            document.body.className = classes.join(' ').trim();
            localStorage.setItem('theme', selected);
        });
    } else {
        console.warn('Theme selector not found');
    }

    // Бургер-меню
    const burger = document.querySelector('.burger');
    const nav = document.querySelector('.main-nav');
    if (burger) {
        burger.addEventListener('click', function() {
            nav.classList.toggle('active');
            burger.classList.toggle('active');
        });
    }

    // Закрытие меню при клике на ссылку
    const navLinks = document.querySelectorAll('.nav-links a');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (nav && nav.classList.contains('active')) {
                nav.classList.remove('active');
                burger.classList.remove('active');
            }
        });
    });
});