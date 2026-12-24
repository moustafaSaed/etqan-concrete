// فتح وقفل القايمة الجانبية على الموبايل.
// على الكمبيوتر القايمة ظاهرة على طول، فالكود ده ملوش لازمة هناك.
// الفكرة: بنحط كلاس "sidebar-open" على الـ body، والـ CSS (في app.css) هو اللي بيطلّع القايمة.

const openButton = document.querySelector('[data-sidebar-open]');

// بتفتح أو تقفل القايمة، وبتحدّث aria-expanded عشان قارئ الشاشة يعرف الحالة
function setSidebarOpen(open) {
    document.body.classList.toggle('sidebar-open', open);
    openButton?.setAttribute('aria-expanded', open ? 'true' : 'false');
}

// زرار "القايمة" اللي فوق بيفتحها
openButton?.addEventListener('click', () => setSidebarOpen(true));

// زرار ✕ والخلفية الغامقة الاتنين عليهم data-sidebar-close، أي واحد فيهم بيقفلها
document.querySelectorAll('[data-sidebar-close]').forEach((element) => {
    element.addEventListener('click', () => setSidebarOpen(false));
});

// زرار Esc في الكيبورد بيقفلها برضه
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setSidebarOpen(false);
    }
});
