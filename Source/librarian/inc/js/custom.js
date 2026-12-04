
// $(document).on(function(){
//   $('.sidebar-menu .nav-pills li a').click(function(){
//     $('.nav-link').removeClass("active");
//     $(this).addClass("active");
// });
// });

/* DataTables : interface en français pour toutes les tables. */
if (window.jQuery && $.fn.DataTable) {
    $.extend(true, $.fn.DataTable.defaults, {
        language: {
            emptyTable:     "Aucune donnée disponible dans le tableau",
            info:           "Affichage de _START_ à _END_ sur _TOTAL_ entrées",
            infoEmpty:      "Affichage de 0 à 0 sur 0 entrée",
            infoFiltered:   "(filtrées depuis un total de _MAX_ entrées)",
            lengthMenu:     "Afficher _MENU_ entrées",
            loadingRecords: "Chargement…",
            processing:     "Traitement…",
            search:         "Rechercher :",
            zeroRecords:    "Aucun élément correspondant trouvé",
            paginate: {
                first:    "Première",
                last:     "Dernière",
                next:     "Suivante",
                previous: "Précédente"
            }
        }
    });
}

/* Le menu latéral est plat (aucun sous-menu à replier) et la barre du haut
 * utilise le menu déroulant natif de Bootstrap : plus de bascule manuelle
 * qui ouvrait/fermait tous les menus à la fois. */

$(document).ready(function(){
    $('.counter').counterUp({
        delay: 15,
        time: 1000
    });
});
