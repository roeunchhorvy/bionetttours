jQuery(document).ready(function($){

    // =========================
    // Onglets dashboard
    // =========================
    const tabs = $('.bionett-tab-link');
    const contents = $('.bionett-tab-content');
    const indicator = $('.bionett-tab-indicator');

    const updateIndicator = el => {
        if(!el.length) return;
        indicator.css({ width: el.outerWidth(), left: el.position().left });
    };

    tabs.on('click', function(){
        const tab = $(this);
        const target = $('#' + tab.data('tab'));
        tabs.removeClass('active').attr('aria-selected','false');
        tab.addClass('active').attr('aria-selected','true');
        contents.removeClass('active');
        target.addClass('active');
        updateIndicator(tab);
    });

    updateIndicator(tabs.filter('.active'));
    $(window).on('resize', () => updateIndicator(tabs.filter('.active')));

    // =========================
    // Boutons Appel / Visio
    // =========================
    $('.bionett-call-btn').each(function(){
        const btn = $(this);
        const link = btn.data('link');
        const [year,month,day] = btn.data('date').split('-').map(Number);
        const [startH,startM] = btn.data('start').split(':').map(Number);
        const [endH,endM] = btn.data('end').split(':').map(Number);

        const checkInterval = () => {
            const now = new Date();
            const startDate = new Date(year, month-1, day, startH, startM);
            const endDate   = new Date(year, month-1, day, endH, endM);
            if(now >= startDate && now <= endDate) btn.prop('disabled', false).css('opacity',1);
            else btn.prop('disabled', true).css('opacity',0.5);
        };

        checkInterval();
        setInterval(checkInterval, 30000);

        btn.on('click', e => {
            e.preventDefault();
            if(!btn.prop('disabled') && link) window.open(link,'_blank');
            else alert('⏰ La visio n’est pas encore disponible.');
        });
    });

    // =========================
    // Initialisation FullCalendar
    // =========================
    const initCalendar = (calendarSelector, dataSource) => {
        const calendarEl = document.querySelector(calendarSelector);
        if(!calendarEl) return null;

        const interventions = dataSource || [];

        const fcEvents = interventions.map(i => ({
            id: i.id,
            title: i.title || i.description || 'Intervention',
            start: i.start || (i.date + 'T' + (i.heure || '09:00')),
            backgroundColor: i.status==='bloqué' ? '#d9534f' : '#5cb85c',
            extendedProps: { 
                status: i.status || 'en attente', 
                adresse: i.adresse || '', 
                client_id: i.client_id || '', 
                client_name: i.client_name || ''
            }
        }));

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            height: 'auto',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: fcEvents,
            eventClick: function(info){
                openModal(info.event);
            },
            dateClick: function(info){
                openModal({start: info.dateStr});
            }
        });

        calendar.render();

        // =========================
        // Modal universel pour admin / ajout
        // =========================
        const openModal = (eventData) => {
            let modal = $('#bionett-intervention-modal');
            if(!modal.length){
                modal = $(`
                    <div id="bionett-intervention-modal" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999;">
                        <div style="background:#fff;padding:20px;width:400px;position:relative;border-radius:8px;">
                            <h3>Intervention</h3>
                            <label>Client: <select id="bionett-client-select"></select></label><br><br>
                            <label>Date: <input type="date" id="bionett-date"></label><br><br>
                            <label>Heure: <input type="time" id="bionett-heure"></label><br><br>
                            <label>Adresse: <input type="text" id="bionett-adresse" readonly></label><br><br>
                            <label>Statut: 
                                <select id="bionett-status">
                                    <option value="en attente">En attente</option>
                                    <option value="validée">Validée</option>
                                    <option value="annulée">Annulée</option>
                                </select>
                            </label><br><br>
                            <button id="bionett-save-intervention">✅ Enregistrer</button>
                            <button id="bionett-close-modal">❌ Fermer</button>
                        </div>
                    </div>
                `);
                $('body').append(modal);
            }

            const clientSelect = $('#bionett-client-select');
            clientSelect.empty();
            if(window.bionettAdminData && window.bionettAdminData.clients){
                window.bionettAdminData.clients.forEach(c => {
                    clientSelect.append(`<option value="${c.id}">${c.name}</option>`);
                });
            }

            if(eventData.extendedProps){
                $('#bionett-date').val(eventData.startStr.split('T')[0]);
                $('#bionett-heure').val(eventData.startStr.split('T')[1] || '09:00');
                $('#bionett-adresse').val(eventData.extendedProps.adresse || '');
                $('#bionett-status').val(eventData.extendedProps.status || 'en attente');
                clientSelect.val(eventData.extendedProps.client_id || '');
            } else {
                $('#bionett-date').val(eventData.start || '');
                $('#bionett-heure').val('09:00');
                $('#bionett-adresse').val('');
                $('#bionett-status').val('en attente');
            }

            modal.show();

            $('#bionett-close-modal').off('click').on('click', ()=>modal.hide());
            $('#bionett-save-intervention').off('click').on('click', function(){
                const data = {
                    action:'bionett_update_intervention',
                    nonce: window.bionettAdminData.nonce,
                    user_id: clientSelect.val(),
                    date1: $('#bionett-date').val(),
                    heure1: $('#bionett-heure').val(),
                    adresse: $('#bionett-adresse').val(),
                    status: $('#bionett-status').val(),
                    description: clientSelect.find('option:selected').text()
                };

                $.post(window.bionettAdminData.ajaxurl, data, function(res){
                    if(res.success){
                        calendar.addEvent({
                            id: res.data.intervention.id,
                            title: res.data.intervention.description,
                            start: res.data.intervention.date+'T'+res.data.intervention.heure,
                            backgroundColor: res.data.intervention.status==='bloqué' ? '#d9534f' : '#5cb85c',
                            extendedProps: res.data.intervention
                        });
                        modal.hide();
                    } else alert('Erreur : '+res.data);
                });
            });
        };

        return calendar;
    };

    // =========================
    // Initialisation calendrier admin / client / CF7
    // =========================
    if($('#bionett-calendar-admin').length && window.bionettAdminData){
        initCalendar('#bionett-calendar-admin', window.bionettAdminData.interventions);
    }

    if($('#bionett-calendar-container').length && window.bionettPlanning){
        initCalendar('#bionett-calendar-container', window.bionettPlanning.interventions);
    }

    if($('#bionett-calendar-container-cf7').length){
        const cf7Interventions = $('#bionett-calendar-container-cf7').data('interventions') || [];
        initCalendar('#bionett-calendar-container-cf7', cf7Interventions);
    }

});
