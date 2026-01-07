jQuery(document).ready(function($){

    // =========================
    // Tableau des dates bloquées (24h et validées)
    // =========================
    let blockedDates = [];

    function updateBlockedDates(interventions){
        blockedDates = interventions
            .filter(i => i.status === 'bloqué')
            .map(i => i.date);
    }

    // =========================
    // Affichage des interventions dans la liste
    // =========================
    function renderInterventions(userId, interventions){
        const container = $(`#bionett-interventions-list-${userId}`);
        container.empty();

        if(!interventions.length){
            container.html('<p>📭 Aucune intervention planifiée.</p>');
            return;
        }

        const ul = $('<ul>');
        interventions.forEach((inter,index)=>{
            const status = inter.status || 'libre';
            const li = $('<li>').text(`${inter.date} – ${inter.heure} – ${inter.description} [${status}]`);
            if(status !== 'bloqué'){
                const validBtn = $('<button>✅ Valider</button>').data({index,user:userId}).on('click',handleStatusChange);
                const cancelBtn = $('<button>❌ Annuler</button>').data({index,user:userId}).on('click',handleStatusChange);
                li.append(' ').append(validBtn,cancelBtn);
            }
            ul.append(li);
        });
        container.append(ul);
    }

    // =========================
    // Modifier le statut d'une intervention
    // =========================
    function handleStatusChange(){
        const btn = $(this);
        const userId = btn.data('user');
        const index = btn.data('index');
        const action = btn.text().includes('Valider') ? 'validate' : 'cancel';

        $.post(bionettPlanning.ajax_url,{
            action:'bionett_change_intervention_status',
            nonce:bionettPlanning.nonce,
            user_id:userId,
            index,
            status:action
        }, res=>{
            if(res.success){
                renderInterventions(userId,res.data.interventions);
                updateBlockedDates(res.data.interventions);
            } else {
                alert('❌ Erreur : '+res.data);
            }
        });
    }

    // =========================
    // Dates minimum (demain)
    // =========================
    const dateFields = $('#date1,#date2,#date3');
    const today = new Date();
    today.setDate(today.getDate()+1);
    const minDate = today.toISOString().split('T')[0];
    dateFields.attr('min',minDate);

    // =========================
    // Chargement des heures disponibles
    // =========================
    function loadAvailableHours(dateField){
        const date = dateField.val();
        const timeField = $('#' + dateField.attr('id').replace('date','heure'));

        if(!date){
            timeField.html('<option value="">Sélectionnez une heure</option>');
            return;
        }

        const selectedDate = new Date(date);
        const now = new Date();
        now.setHours(now.getHours()+24);

        if(selectedDate < now || blockedDates.includes(date)){
            timeField.html('<option value="">Aucune heure disponible</option>');
            return;
        }

        $.post(bionettPlanning.ajax_url,{
            action:'get_available_hours',
            nonce:bionettPlanning.nonce,
            date:date
        }, res=>{
            timeField.empty().append('<option value="">Sélectionnez une heure</option>');
            if(res.success){
                res.data.available_hours.forEach(h => {
                    timeField.append(`<option value="${h}">${h}</option>`);
                });
            }
        });
    }

    dateFields.on('change', function(){ loadAvailableHours($(this)); });

    // =========================
    // Soumission du formulaire
    // =========================
    $('.bionett-add-intervention-form').on('submit', function(e){
        e.preventDefault();
        const form = $(this);
        const userId = form.find('[name="user_id"]').val();
        const description = form.find('[name="description"]').val();
        const contrat = form.find('[name="contrat_souhaite"]').val();
        const reduction = form.find('[name="reduction"]').val();

        const dates = [];
        for(let i=1;i<=3;i++){
            const date = form.find(`#date${i}`).val();
            const heure = form.find(`#heure${i}`).val();
            if(date && heure){
                dates.push({date,heure});
            }
        }

        if(!userId || !description || dates.length===0){
            alert('⚠️ Veuillez remplir au moins une date avec heure et la description.');
            return;
        }

        const data = {
            action:'bionett_update_intervention',
            nonce:bionettPlanning.nonce,
            user_id:userId,
            description,
            contrat_souhaite:contrat,
            reduction
        };

        dates.forEach((d,i)=>{
            data[`date${i+1}`] = d.date;
            data[`heure${i+1}`] = d.heure;
        });

        $.post(bionettPlanning.ajax_url, data, res=>{
            if(res.success){
                const container = $(`#bionett-interventions-list-${userId}`);
                container.attr('data-interventions', JSON.stringify(res.data.interventions));
                renderInterventions(userId,res.data.interventions);
                updateBlockedDates(res.data.interventions);
                form[0].reset();
                dateFields.each(function(){ loadAvailableHours($(this)); });
            } else {
                alert('❌ Erreur : '+res.data);
            }
        });
    });

    // =========================
    // Initialisation des interventions existantes
    // =========================
    $('.bionett-mes-interventions').each(function(){
        const container = $(this);
        const raw = container.attr('data-interventions') || container.data('interventions');
        let interventions = [];
        if(raw){
            try{ interventions = typeof raw==='string'?JSON.parse(raw):raw; }catch(e){ interventions=[]; }
        }
        const userId = container.data('user');
        renderInterventions(userId,interventions);
        updateBlockedDates(interventions);
    });

});
