import './bootstrap';
import { SimaqAjax } from './helpers/ajax';
import { SimaqAlert } from './helpers/alert';
import { SimaqDataTable } from './helpers/datatable';
import { SimaqForm } from './helpers/form';
import { SimaqLoading } from './helpers/loading';
import './modules/absensi';
import './modules/foundation';
import './modules/faq';
import './modules/guru';
import './modules/halaqoh';
import './modules/islamic-quotes';
import './modules/guided-meeting';
import './modules/jadwal-halaqoh';
import './modules/jurnal-pembinaan';
import './modules/keanggotaan-halaqoh';
import './modules/laporan';
import './modules/profile';
import './modules/public-portal';
import './modules/public-registrations';
import './modules/pwa';
import './modules/roles';
import './modules/learning-history';
import './modules/users';

window.Simaq = {
    ajax: SimaqAjax,
    alert: SimaqAlert,
    datatable: SimaqDataTable,
    form: SimaqForm,
    loading: SimaqLoading,
};
