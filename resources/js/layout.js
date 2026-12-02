import {
    createIcons,
    Bell,
    ChevronDown,
    ClipboardList,
    FileText,
    Maximize,
    Menu,
    Moon,
    NotebookPen,
    LogOut,
    House,
    Scale,
    Search,
    Settings,
    Sun,
    UserRound,
    Users,
} from 'lucide';

createIcons({
    icons: {
        Bell,
        ChevronDown,
        ClipboardList,
        FileText,
        Maximize,
        Menu,
        Moon,
        NotebookPen,
        LogOut,
        House,
        Scale,
        Search,
        Settings,
        Sun,
        UserRound,
        Users,
    },
});

const body = document.body;
const root = document.documentElement;

const closeDropdowns = () => {
    document.querySelectorAll('.app-dropdown.show').forEach((dropdown) => dropdown.classList.remove('show'));
};

document.getElementById('sidebar-toggle')?.addEventListener('click', () => {
    if (window.innerWidth > 991) {
        body.classList.toggle('sidebar-collapsed');
    } else {
        body.classList.toggle('nav-open');
    }
});

document.getElementById('sidebar-mask')?.addEventListener('click', () => {
    body.classList.remove('nav-open');
});

document.querySelectorAll('[data-dropdown-toggle]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.stopPropagation();
        const dropdown = button.parentElement;
        const wasOpen = dropdown.classList.contains('show');
        closeDropdowns();

        if (!wasOpen) {
            dropdown.classList.add('show');
        }
    });
});

document.addEventListener('click', closeDropdowns);

document.getElementById('theme-toggle')?.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
});

document.getElementById('fullscreen-toggle')?.addEventListener('click', () => {
    if (document.fullscreenElement) {
        document.exitFullscreen();
    } else {
        root.requestFullscreen?.();
    }
});
