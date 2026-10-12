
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

$( ".dropdown-toggle" ).click(function() {
  $( ".dropdown-menu" ).toggle( "1000", function() {
    // Animation complete.
  });
});
$( ".menu-toggle1" ).click(function() {
  $( ".menus1" ).toggle( "1000", function() {
    // Animation complete.
  });
});
$( ".menu-toggle2" ).click(function() {
  $( ".menus2" ).toggle( "1000", function() {
    // Animation complete.
  });
});
$( ".menu-toggle3" ).click(function() {
  $( ".menus3" ).toggle( "1000", function() {
    // Animation complete.
  });
});
$( ".menu-toggle5" ).click(function() {
  $( ".menu3" ).toggle( "1000", function() {
    // Animation complete.
  });
});
$( ".menu-toggle4" ).click(function() {
  $( ".menus4" ).toggle( "1000", function() {
    // Animation complete.
  });
});

$(document).ready(function(){
    $('.counter').counterUp({
        delay: 15,
        time: 1000
    });
});
