import axios from 'axios';
import $ from 'jquery';
import 'datatables.net-dt';
import 'datatables.net-responsive-dt';
import Swal from 'sweetalert2';
import toastr from 'toastr';
import {
    BookOpenCheck,
    Activity,
    ArrowLeft,
    ArrowRight,
    BadgeCheck,
    BarChart3,
    Bell,
    BookHeart,
    BookMarked,
    BookOpen,
    CalendarCheck2,
    CalendarDays,
    CalendarOff,
    CalendarPlus,
    CalendarX,
    ChartNoAxesCombined,
    CheckCheck,
    ChevronDown,
    ChevronRight,
    ChevronUp,
    Circle,
    CircleCheck,
    CircleHelp,
    CircleUserRound,
    Clock3,
    ClipboardCheck,
    Copy,
    ContactRound,
    createIcons,
    Download,
    Eye,
    EyeOff,
    GraduationCap,
    History,
    Inbox,
    Info,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    LockKeyhole,
    MapPin,
    Menu,
    MessageCircleWarning,
    MessageCircleQuestion,
    MoonStar,
    MoreHorizontal,
    NotebookPen,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Play,
    Plus,
    Power,
    Quote,
    RotateCcw,
    Save,
    Search,
    SearchX,
    ScrollText,
    Send,
    ShieldCheck,
    ShieldPlus,
    Sparkles,
    Star,
    Sun,
    Target,
    Trash2,
    UserCheck,
    UserPlus,
    UserX,
    WifiOff,
    Users,
    UsersRound,
    X,
} from 'lucide';

import 'sweetalert2/dist/sweetalert2.min.css';
import 'toastr/build/toastr.min.css';

window.axios = axios;
window.$ = $;
window.jQuery = $;
window.Swal = Swal;
window.toastr = toastr;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

function notifySessionExpired() {
    window.dispatchEvent(new CustomEvent('simaq:session-expired', { detail: { status: 419 } }));
}

if (! window.__simaqSessionRecoveryInterceptors) {
    window.__simaqSessionRecoveryInterceptors = true;

    window.axios.interceptors.response.use(
        (response) => response,
        (error) => {
            if (error.response?.status === 419) {
                notifySessionExpired();
            }

            return Promise.reject(error);
        },
    );

    const nativeFetch = window.fetch?.bind(window);

    if (nativeFetch) {
        window.fetch = (...args) => nativeFetch(...args).then((response) => {
            if (response.status === 419) {
                notifySessionExpired();
            }

            return response;
        });
    }
}

const csrfToken = document.head.querySelector('meta[name="csrf-token"]')?.content;

if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
}

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: 'toast-top-right',
    timeOut: 3500,
    extendedTimeOut: 1500,
};

const simaqIcons = {
    Activity,
    ArrowLeft,
    ArrowRight,
    BadgeCheck,
    BarChart3,
    Bell,
    BookOpenCheck,
    BookHeart,
    BookMarked,
    BookOpen,
    CalendarCheck2,
    CalendarDays,
    CalendarOff,
    CalendarPlus,
    CalendarX,
    ChartNoAxesCombined,
    CheckCheck,
    ChevronDown,
    ChevronRight,
    ChevronUp,
    Circle,
    CircleCheck,
    CircleHelp,
    CircleUserRound,
    Clock3,
    ClipboardCheck,
    Copy,
    ContactRound,
    Download,
    Eye,
    EyeOff,
    GraduationCap,
    History,
    Inbox,
    Info,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    LockKeyhole,
    MapPin,
    Menu,
    MessageCircleWarning,
    MessageCircleQuestion,
    MoonStar,
    MoreHorizontal,
    NotebookPen,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Play,
    Plus,
    Power,
    Quote,
    RotateCcw,
    Save,
    Search,
    SearchX,
    ScrollText,
    Send,
    ShieldCheck,
    ShieldPlus,
    Sparkles,
    Star,
    Sun,
    Target,
    Trash2,
    UserCheck,
    UserPlus,
    UserX,
    WifiOff,
    Users,
    UsersRound,
    X,
};

window.refreshSimaqIcons = () => createIcons({ icons: simaqIcons });
