import {
    BookOpenText, Camera, CameraOff, CircleCheck, CircleMinus, ClipboardList, Coins, Download, Eye, History, Image, ListFilter, Package,
    PackageOpen, Pencil, Plus, Ruler, Save, ScanBarcode, Search, Tag, Tags, Text, TriangleAlert, Truck, Upload, Warehouse, X, createIcons,
} from 'lucide';
import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

createIcons({
    icons: {
        BookOpenText, Camera, CameraOff, CircleCheck, CircleMinus, ClipboardList, Coins, Download, Eye, History, Image, ListFilter, Package,
        PackageOpen, Pencil, Plus, Ruler, Save, ScanBarcode, Search, Tag, Tags, Text, TriangleAlert, Truck, Upload, Warehouse, X,
    },
    attrs: { class: 'product-icon', 'aria-hidden': 'true', focusable: 'false' },
});

document.querySelectorAll('select[data-catalogo-buscador]').forEach(select => {
    const description = select.getAttribute('aria-describedby');
    const invalid = select.getAttribute('aria-invalid');

    new TomSelect(select, {
        create: false,
        maxOptions: null,
        refreshThrottle: 0,
        plugins: select.required ? [] : { clear_button: { title: 'Limpiar selección' } },
        placeholder: select.options[0]?.text,
        render: {
            no_results: () => '<div class="no-results">Sin coincidencias</div>',
        },
        onInitialize() {
            select.setAttribute('aria-hidden', 'true');
            if (description) this.control_input.setAttribute('aria-describedby', description);
            if (invalid) this.control_input.setAttribute('aria-invalid', invalid);
            if (select.required) this.control_input.setAttribute('aria-required', 'true');
        },
    });
});
