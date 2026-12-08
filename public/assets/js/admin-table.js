/*
 * Admin list tables: search, dropdown filters, sorting and paging.
 *
 * Markup:
 *   <table id="x" data-admin-table data-noun="products" data-sort="0" data-direction="asc">
 *   <x-admin.filters table="x"> <select data-filter="status">…</select> </x-admin.filters>
 *
 * A row matches a filter when its data-<name> attribute contains the chosen value
 * (space separated for several values). data-type="days" compares a unix timestamp instead.
 * Chosen filters are kept in the URL, so they survive a reload or a status toggle.
 */
(function () {
    document.querySelectorAll('table[data-admin-table]').forEach(function (element) {
        var bar = document.querySelector('[data-filters-for="' + element.id + '"]');
        var searchInput = bar.querySelector('[data-filter-search]');
        var selects = Array.prototype.slice.call(bar.querySelectorAll('select[data-filter]'));
        var clearButton = bar.querySelector('[data-filter-clear]');
        var noun = element.dataset.noun;
        var params = new URLSearchParams(window.location.search);

        searchInput.value = params.get('q') || '';

        selects.forEach(function (select) {
            select.value = params.get(select.dataset.filter) || '';

            // An unknown value in the URL leaves nothing selected; fall back to "All".
            if (select.selectedIndex < 0) {
                select.value = '';
            }
        });

        // Limit a dropdown to the options that belong to another dropdown's value.
        function syncDependentOptions() {
            selects.forEach(function (select) {
                var parentName = select.dataset.dependsOn;

                if (!parentName) {
                    return;
                }

                var parent = bar.querySelector('select[data-filter="' + parentName + '"]');

                Array.prototype.forEach.call(select.options, function (option) {
                    var owner = option.dataset[parentName];
                    option.hidden = Boolean(parent.value && owner && owner !== parent.value);

                    if (option.hidden && option.selected) {
                        select.value = '';
                    }
                });
            });
        }

        function matches(row) {
            return selects.every(function (select) {
                var value = select.value;

                if (!value) {
                    return true;
                }

                var actual = row.getAttribute('data-' + select.dataset.filter) || '';

                if (select.dataset.type === 'days') {
                    return Number(actual) >= Date.now() / 1000 - Number(value) * 86400;
                }

                return actual.split(' ').indexOf(value) !== -1;
            });
        }

        DataTable.ext.search.push(function (settings, searchData, index) {
            return settings.nTable !== element || matches(settings.aoData[index].nTr);
        });

        syncDependentOptions();

        var table = new DataTable(element, {
            order: [[Number(element.dataset.sort || 0), element.dataset.direction || 'asc']],
            pageLength: 10,
            search: { search: searchInput.value },
            dom: 'rt<"admin-dt-footer"lip>',
            columnDefs: [{ targets: -1, orderable: false, searchable: false }],
            language: {
                lengthMenu: 'Rows _MENU_',
                emptyTable: 'No ' + noun + ' found.',
                zeroRecords: 'No ' + noun + ' match your filters.',
                info: 'Showing _START_ to _END_ of _TOTAL_ ' + noun,
                infoEmpty: 'Showing 0 ' + noun,
                infoFiltered: '(filtered from _MAX_)',
                paginate: { first: '«', previous: '‹', next: '›', last: '»' },
            },
        });

        function syncState() {
            var url = new URL(window.location.href);
            var active = false;

            [['q', searchInput]].concat(selects.map(function (select) {
                return [select.dataset.filter, select];
            })).forEach(function (pair) {
                var name = pair[0];
                var control = pair[1];

                control.classList.toggle('is-active', Boolean(control.value));

                if (control.value) {
                    url.searchParams.set(name, control.value);
                    active = true;
                } else {
                    url.searchParams.delete(name);
                }
            });

            clearButton.hidden = !active;
            window.history.replaceState(null, '', url);
        }

        function apply() {
            syncDependentOptions();
            syncState();
            table.search(searchInput.value).draw();
        }

        searchInput.addEventListener('input', apply);

        selects.forEach(function (select) {
            select.addEventListener('change', apply);
        });

        clearButton.addEventListener('click', function () {
            searchInput.value = '';
            selects.forEach(function (select) { select.value = ''; });
            apply();
            searchInput.focus();
        });

        syncState();
    });
})();
