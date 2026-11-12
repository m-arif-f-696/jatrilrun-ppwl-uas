{{-- Penyimpanan sementara (localStorage) untuk event & admin sampai endpoint API siap. Ganti isi fungsi dengan Axios saat API tersedia. --}}
<script>
    window.adminStore = (() => {
        const K = { admins: 'jatrilrun.superadmin.admins', events: 'jatrilrun.admin.events' };
        const seedAdmins = [
            { id: 1, name: 'Raka', email: 'raka@jatrilrun.com', events: ['Bali Trail Run 2026', 'Merapi Run 2026'], role: 'lead', active: true },
            { id: 2, name: 'Nadia', email: 'nadia@jatrilrun.com', events: ['Bali Trail Run 2026'], role: 'view', active: true },
            { id: 3, name: 'Dimas', email: 'dimas@jatrilrun.com', events: ['Merapi Run 2026'], role: 'view_edit', active: false },
        ];
        const seedEventNames = ['Bali Trail Run 2026', 'Merapi Run 2026'];
        const read = (k, fallback) => { try { const v = JSON.parse(localStorage.getItem(k)); return Array.isArray(v) ? v : fallback; } catch { return fallback; } };
        const write = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };
        const nextId = (list) => Math.max(0, ...list.map((x) => x.id)) + 1;
        const fmt = (d, o) => d.toLocaleDateString('id-ID', o);

        return {
            roles: { view: 'View', view_edit: 'View + Edit', lead: 'Lead' },
            admins: () => read(K.admins, seedAdmins),
            findAdmin(id) { return this.admins().find((a) => a.id === Number(id)) ?? null; },
            saveAdmin(admin) {
                const list = this.admins();
                const i = list.findIndex((a) => a.id === admin.id);
                if (i >= 0) list[i] = admin; else { admin.id = nextId(list); list.push(admin); }
                write(K.admins, list);
                return admin;
            },
            removeAdmin(id) { write(K.admins, this.admins().filter((a) => a.id !== Number(id))); },
            events: () => read(K.events, []),
            addEvent(e) { const list = this.events(); e.id = Math.max(100, ...list.map((x) => x.id)) + 1; list.push(e); write(K.events, list); return e; },
            findEvent(id) { return this.events().find((e) => e.id === Number(id)) ?? null; },
            updateEvent(id, patch) {
                const list = this.events(), i = list.findIndex((e) => e.id === Number(id));
                if (i >= 0) { list[i] = { ...list[i], ...patch }; write(K.events, list); }
            },
            removeEvent(id) { write(K.events, this.events().filter((e) => e.id !== Number(id))); },
            eventNames() { return [...new Set([...seedEventNames, ...this.events().map((e) => e.name)])]; },
            dateRange(start, end) {
                if (!start) return '';
                const a = new Date(start + 'T00:00:00'), b = end ? new Date(end + 'T00:00:00') : a;
                const full = { day: 'numeric', month: 'long', year: 'numeric' };
                if (+a === +b) return fmt(a, full);
                if (a.getMonth() === b.getMonth() && a.getFullYear() === b.getFullYear()) return a.getDate() + '–' + fmt(b, full);
                return fmt(a, { day: 'numeric', month: 'long' }) + ' – ' + fmt(b, full);
            },
        };
    })();
</script>