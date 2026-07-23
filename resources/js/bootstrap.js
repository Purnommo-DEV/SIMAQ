import axios from 'axios';
import $ from 'jquery';
import 'datatables.net-dt';
import 'datatables.net-responsive-dt';
import Swal from 'sweetalert2';
import toastr from 'toastr';
import {
    BookOpenCheck,
    Activity,
    BarChart3,
    Bell,
    BookMarked,
    CalendarDays,
    CalendarPlus,
    CalendarX,
    ChartNoAxesCombined,
    ChevronDown,
    ChevronUp,
    Circle,
    CircleUserRound,
    Clock3,
    ClipboardCheck,
    Copy,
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
    MapPin,
    Menu,
    MoonStar,
    NotebookPen,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Plus,
    Quote,
    RotateCcw,
    Save,
    Search,
    ShieldCheck,
    ShieldPlus,
    Sparkles,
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
    BarChart3,
    Bell,
    BookOpenCheck,
    BookMarked,
    CalendarDays,
    CalendarPlus,
    CalendarX,
    ChartNoAxesCombined,
    ChevronDown,
    ChevronUp,
    Circle,
    CircleUserRound,
    Clock3,
    ClipboardCheck,
    Copy,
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
    MapPin,
    Menu,
    MoonStar,
    NotebookPen,
    PanelLeftClose,
    PanelLeftOpen,
    Pencil,
    Plus,
    Quote,
    RotateCcw,
    Save,
    Search,
    ShieldCheck,
    ShieldPlus,
    Sparkles,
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
