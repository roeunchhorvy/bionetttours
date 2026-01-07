jQuery(document).ready(function($){

    // =========================
    // Onglets dashboard
    // =========================
    function updateIndicator() {
        var $activeTab = $('.bionett-tab-link.active');
        var $indicator = $('.bionett-tab-indicator');
        if($activeTab.length && $indicator.length){
            $indicator.css({
                width: $activeTab.outerWidth(),
                left: $activeTab.position().left
            });
        }
    }

    $('.bionett-tab-link').click(function(){
        var tab = $(this).data('tab');
        $(this).addClass('active').siblings().removeClass('active').attr('aria-selected','false');
        $(this).attr('aria-selected','true');
        $('.bionett-tab-content').removeClass('active');
        $('#' + tab).addClass('active');
        updateIndicator();
    });

    updateIndicator();
    $(window).resize(updateIndicator);

    // =========================
    // Points fidélité
    // =========================
    function updatePoints(user_id, points, isAdd){
        $.post(bionett_ajax.ajaxurl, {
            action: 'bionett_update_points',
            user_id: user_id,
            points: points,
            is_add: isAdd ? 1 : 0,
            _wpnonce: bionett_ajax.nonce
        }, function(response){
            var msg = $('#bionett-points-msg-' + user_id);
            if(response.success){
                $('#bionett-points-' + user_id).text(response.data.points);
                msg.text('✅ Points mis à jour').css('color','green');
                $('#bionett-points-input-' + user_id).val('');
                $('.bionett-add-points[data-user="'+user_id+'"], .bionett-remove-points[data-user="'+user_id+'"]').prop('disabled', true);
            } else {
                msg.text('❌ Erreur').css('color','red');
            }
        });
    }

    $('input[id^="bionett-points-input-"]').on('input', function(){
        var user_id = $(this).attr('id').replace('bionett-points-input-','');
        var val = parseInt($(this).val());
        var enable = !isNaN(val) && val > 0;
        $('.bionett-add-points[data-user="'+user_id+'"], .bionett-remove-points[data-user="'+user_id+'"]').prop('disabled', !enable);
    });

    $('.bionett-add-points, .bionett-remove-points').click(function(e){
        e.preventDefault();
        var user_id = $(this).data('user');
        var points = parseInt($('#bionett-points-input-' + user_id).val()) || 0;
        if(points > 0) updatePoints(user_id, points, $(this).hasClass('bionett-add-points'));
    });

    // =========================
    // Devis / Factures bidirectionnels
    // =========================
    function updateDevisFacture(row, user_id, numero, action_type, type){
        $.post(bionett_ajax.ajaxurl, {
            action: type === 'devis' ? 'bionett_update_devis_status' : 'bionett_update_facture_status',
            user_id: user_id,
            numero: numero,
            action_type: action_type
        }, function(resp){
            if(resp.success){
                row.find('.status-client').text(resp.data.status_client);
                row.find('.status-admin').text(resp.data.status_admin);
            } else alert('Erreur : ' + resp.data);
        });
    }

    $('.bionett-btn-valider, .bionett-btn-annuler').click(function(e){
        e.preventDefault();
        var btn = $(this);
        var row = btn.closest('tr');
        var numero = row.data('devis') || row.data('facture');
        var type = row.data('devis') ? 'devis' : 'facture';
        updateDevisFacture(row, 0, numero, btn.data('action'), type);
    });

    // =========================
    // Interventions Planning
    // =========================
    $('.bionett-status-btn').click(function(){
        var btn = $(this);
        $.post(bionett_ajax.ajaxurl, {
            action: 'bionett_change_intervention_status',
            nonce: bionett_ajax.nonce,
            user_id: btn.data('user'),
            index: btn.data('index'),
            status: btn.data('status')
        }, function(resp){
            if(resp.success) location.reload();
            else alert('Erreur : '+resp.data);
        });
    });

    $('.bionett-add-intervention').click(function(){
        var btn = $(this);
        var desc = prompt('Description intervention :');
        if(!desc) return;

        $.post(bionett_ajax.ajaxurl,{
            action: 'bionett_update_intervention',
            nonce: bionett_ajax.nonce,
            user_id: btn.data('user'),
            date1: btn.data('date'),
            heure1: btn.data('hour'),
            description: desc
        }, function(resp){
            if(resp.success) location.reload();
            else alert('Erreur : '+resp.data);
        });
    });

    // =========================
    // Bouton Appel / Visio direct
    // =========================
    $('.bionett-call-btn').each(function(){
        var btn = $(this);
        var link = btn.data('link');
        var dateParts = btn.data('date').split('-');
        var startParts = btn.data('start').split(':');
        var endParts = btn.data('end').split(':');

        function toggleButton(){
            var now = new Date();
            var startDate = new Date(dateParts[0], dateParts[1]-1, dateParts[2], startParts[0], startParts[1]);
            var endDate = new Date(dateParts[0], dateParts[1]-1, dateParts[2], endParts[0], endParts[1]);
            var enabled = now >= startDate && now <= endDate;
            btn.prop('disabled', !enabled).css('opacity', enabled ? 1 : 0.5);
        }

        toggleButton();
        setInterval(toggleButton, 30000);

        btn.click(function(e){
            e.preventDefault();
            if(!btn.prop('disabled') && link) window.open(link, '_blank');
            else alert('⏰ La visio n’est pas encore disponible.');
        });
    });

    // =========================
    // FullCalendar Mes Interventions
    // =========================
    const calendarEl = document.getElementById('bionett-calendar-container');
    if(calendarEl && typeof bionettPlanning !== 'undefined'){
        const interventions = bionettPlanning.interventions || [];
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            height: 'auto',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            events: interventions.map(i => ({
                title: i.description + (i.status ? ` [${i.status}]` : ''),
                start: i.date + 'T' + (i.heure || '07:00') + ':00',
                backgroundColor: i.status==='bloqué' ? '#d9534f' : '#5cb85c',
                className: i.status==='bloqué' ? 'fc-event-bloquee' : 'fc-event-libree'
            }))
        });
        calendar.render();

        $('.bionett-add-intervention-form').on('submit', function(e){
            e.preventDefault();
            const form = $(this);
            const dateVal = form.find('[name="date"]').val();
            const heureVal = form.find('[name="heure"]').val();
            const description = form.find('[name="description"]').val();
            const userId = form.find('[name="user_id"]').val();

            if(!dateVal || !heureVal || !description){ alert('Veuillez renseigner la date, l’heure et une description.'); return; }

            $.post(bionettPlanning.ajax_url,{
                action:'bionett_update_intervention',
                nonce:bionettPlanning.nonce,
                user_id: userId,
                date1: dateVal,
                heure1: heureVal,
                description: description
            }, function(res){
                if(res.success){
                    calendar.addEvent({ title: description+' [libre]', start: dateVal+'T'+heureVal, backgroundColor:'#5cb85c' });
                    form[0].reset();
                } else alert('Erreur : '+res.data);
            });
        });
    }

    // =========================
    // Rafraîchissement Dashboard Admin
    // =========================
    function bionettRefreshDashboard() {
        $.post(bionett_ajax.ajaxurl, { action: 'bionett_dashboard_refresh' }, function(res){
            if(!res.success) return;

            $('#bionett-recent-files').html(res.data.recent_files.map(f => 
                `<li>${f.name} | Client: ${f.user} | Type: ${f.type} | <a href="${f.download}" target="_blank">Télécharger</a></li>`
            ).join('') || '<li>Aucun fichier récent.</li>');

            $('#bionett-recent-users').html(res.data.recent_clients.map(u => 
                `<li>${u.display_name} | ID: ${u.ID} | Email: ${u.user_email}</li>`
            ).join('') || '<li>Aucun client récent.</li>');

            $('#bionett-points-fidelite').html(res.data.points.map(p => 
                `<li>Utilisateur ID: ${p.user_id} | Points: ${p.points}</li>`
            ).join('') || '<li>Aucun point fidélité à afficher.</li>');
        });
    }

    bionettRefreshDashboard();
    setInterval(bionettRefreshDashboard, 60000);

});
