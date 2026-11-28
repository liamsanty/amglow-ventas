window.addEventListener('DOMContentLoaded', event => {
    // Simple-DataTables
    // https://github.com/fiduswriter/Simple-DataTables/wiki

    const datatablesSimple = document.getElementById('datatablesSimple');
    if (datatablesSimple) {
        new simpleDatatables.DataTable(datatablesSimple, {
            labels: {
                placeholder: 'Buscar...',
                searchTitle: 'Buscar en la tabla',
                searchLabel: 'Buscar',
                sortHint: 'Ordenar por esta columna',
                perPage: 'filas por página',
                pageTitle: 'Página {page}',
                noRows: 'No hay registros',
                noResults: 'No hay resultados para esa búsqueda',
                info: 'Mostrando {start} a {end} de {rows} registros',
            },
        });
    }
});
