{{-- resources/views/dir/demandeAutorisations/modals/notifications-modal.blade.php --}}
{{-- Modale d'envoi des notifications (email + WhatsApp), charte ANAC. --}}

@once
<style>
    .modal[id^="sendNotificationModal"] .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 14px;
        box-shadow: 0 18px 45px rgba(11, 44, 77, 0.22);
    }

    /* En-tete degrade : identifie fortement la modale. */
    .modal[id^="sendNotificationModal"] .anac-notify__header {
        padding: 0.95rem 1.15rem;
        border-bottom: 0;
        background: linear-gradient(135deg, var(--anac-primary) 0%, #1d5f96 100%);
        color: var(--anac-white);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__header .modal-title {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        color: var(--anac-white);
        font-size: 1rem;
        font-weight: 600;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__header-icon {
        display: inline-flex;
        flex: 0 0 34px;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.18);
        color: var(--anac-white);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__header-code {
        display: inline-block;
        margin-left: 0.35rem;
        padding: 1px 8px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.18);
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.03em;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__header .close {
        color: var(--anac-white);
        opacity: 0.85;
        text-shadow: none;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__header .close:hover {
        opacity: 1;
    }

    .modal[id^="sendNotificationModal"] .modal-body {
        max-height: 68vh;
        overflow-y: auto;
        padding: 1.15rem;
        background: #fbfcfe;
    }

    /* Bandeau de contexte du dossier notifie. */
    .modal[id^="sendNotificationModal"] .anac-notify__context {
        margin-bottom: 1rem;
        padding: 0.9rem 1rem;
        border: 1px solid #dbe6f3;
        border-left: 3px solid var(--anac-primary);
        border-radius: 12px;
        background: linear-gradient(180deg, #f7fafd 0%, #eef4fb 100%);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__context-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.6rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__code {
        color: var(--anac-primary);
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: 0.01em;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__type {
        padding: 2px 9px;
        border-radius: 10px;
        background: #dfeafa;
        color: var(--anac-primary);
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 0.5rem;
        margin: 0;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__meta-item {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.45rem 0.55rem;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.75);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__meta-icon {
        display: inline-flex;
        flex: 0 0 28px;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e3edf9;
        color: var(--anac-primary);
        font-size: 0.78rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__meta dt {
        color: var(--anac-gray-600);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__meta dd {
        margin: 0;
        color: var(--anac-primary);
        font-size: 0.84rem;
        font-weight: 600;
    }

    /* Cartes de canaux : email (bleu) et WhatsApp (vert). */
    .modal[id^="sendNotificationModal"] .anac-notify__channel {
        height: 100%;
        margin-bottom: 1rem;
        padding: 0.9rem 0.95rem;
        border: 1px solid #e3e8ef;
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 1px 2px rgba(11, 44, 77, 0.06);
        transition: box-shadow 0.18s ease, transform 0.18s ease;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(11, 44, 77, 0.10);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel--email {
        border-top: 3px solid var(--anac-primary);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel--whatsapp {
        border-top: 3px solid #1e8e4e;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-head {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin-bottom: 0.65rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-icon {
        display: inline-flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        font-size: 0.95rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-icon--email {
        background: #e8f0fa;
        color: var(--anac-primary);
        box-shadow: 0 0 0 4px rgba(29, 95, 150, 0.08);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-icon--whatsapp {
        background: #e6f6ec;
        color: #1e8e4e;
        box-shadow: 0 0 0 4px rgba(30, 142, 78, 0.10);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-title {
        margin: 0;
        color: var(--anac-primary);
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-count {
        margin: 0;
        color: var(--anac-gray-600);
        font-size: 0.76rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__channel-count span {
        display: inline-block;
        min-width: 22px;
        padding: 0 6px;
        border-radius: 9px;
        background: #eef4fb;
        color: var(--anac-primary);
        font-weight: 800;
        text-align: center;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__hint {
        margin: 0.45rem 0 0;
        color: var(--anac-gray-600);
        font-size: 0.74rem;
        line-height: 1.5;
    }

    /* Apercu en direct des destinataires. */
    .modal[id^="sendNotificationModal"] .anac-notify__preview {
        padding: 0.85rem 0.95rem;
        border: 1px dashed #c3d5e8;
        border-radius: 12px;
        background: #f5f9ff;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__preview-title {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        margin: 0 0 0.55rem;
        color: var(--anac-primary);
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__preview-label {
        margin: 0 0 0.3rem;
        color: var(--anac-gray-600);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__preview .badge {
        padding: 0.32em 0.65em;
        border-radius: 10px;
        font-weight: 600;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__preview .badge--info {
        background: #e8f0fa;
        color: var(--anac-primary);
    }

    .modal[id^="sendNotificationModal"] .anac-notify__preview .badge--success {
        background: #e6f6ec;
        color: #1e8e4e;
    }

    /* Pied de modale : rappel + actions. */
    .modal[id^="sendNotificationModal"] .anac-notify__footer-wrap {
        display: block;
        padding: 0.85rem 1.15rem;
        border-top: 1px solid #e6ecf3;
        background: #f8fafc;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
        justify-content: space-between;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__footer-hint {
        flex: 1 1 260px;
        margin: 0;
        color: var(--anac-gray-600);
        font-size: 0.76rem;
        line-height: 1.5;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__footer-actions {
        display: flex;
        gap: 0.5rem;
    }

    .modal[id^="sendNotificationModal"] .anac-notify__footer-actions .anac-action {
        box-shadow: 0 2px 6px rgba(11, 44, 77, 0.15);
    }
</style>
@endonce

<div class="modal fade" id="sendNotificationModal-{{ $demande->id }}" tabindex="-1" role="dialog"
     aria-labelledby="sendNotificationModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header anac-notify__header">
                <h5 class="modal-title" id="sendNotificationModalLabel-{{ $demande->id }}">
                    <span class="anac-notify__header-icon">
                        <i class="fas fa-bell" aria-hidden="true"></i>
                    </span>
                    <span>
                        @lang('trans.send_notifications')
                        <span class="anac-notify__header-code">{{ $demande->code }}</span>
                    </span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="notificationForm-{{ $demande->id }}" action="{{ route('send.notifications', $demande->id) }}" method="POST">
                @csrf
                <input type="hidden" name="demande_id" value="{{ $demande->id }}">

                <div class="modal-body">
                    {{-- Rappel du dossier notifié : code, type, type de vol et période. --}}
                    <div class="anac-notify__context">
                        <div class="anac-notify__context-head">
                            <span class="anac-notify__code">
                                <i class="fas fa-hashtag" aria-hidden="true"></i> {{ $demande->code }}
                            </span>
                            <span class="anac-notify__type">{{ optional($demande->type)->libelle ?? 'N/A' }}</span>
                        </div>
                        <dl class="anac-notify__meta">
                            <div class="anac-notify__meta-item">
                                <span class="anac-notify__meta-icon">
                                    <i class="fas fa-plane" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <dt>@lang('trans.type_vol')</dt>
                                    <dd>{{ optional($demande->typeVol)->nom ?? 'N/A' }}</dd>
                                </div>
                            </div>
                            <div class="anac-notify__meta-item">
                                <span class="anac-notify__meta-icon">
                                    <i class="far fa-calendar-alt" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <dt>@lang('trans.periode')</dt>
                                    <dd>{{ $demande->date_debut }} &rarr; {{ $demande->date_fin }}</dd>
                                </div>
                            </div>
                        </dl>
                    </div>

                    <div class="row">
                        {{-- Canal e-mail --}}
                        <div class="col-lg-6">
                            <div class="anac-notify__channel anac-notify__channel--email">
                                <div class="anac-notify__channel-head">
                                    <span class="anac-notify__channel-icon anac-notify__channel-icon--email">
                                        <i class="fas fa-envelope" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <p class="anac-notify__channel-title">@lang('trans.destinataires_email')</p>
                                        <p class="anac-notify__channel-count">
                                            <span id="emailCount-{{ $demande->id }}">0</span> @lang('trans.recipients')
                                        </p>
                                    </div>
                                </div>

                                <label class="sr-only" for="email_recipients-{{ $demande->id }}">
                                    @lang('trans.destinataires_email')
                                </label>
                                <select class="form-control email-recipients"
                                        id="email_recipients-{{ $demande->id }}"
                                        name="email_recipients[]" multiple="multiple">
                                    @if(isset($demande->user) && $demande->user->email)
                                        <option value="{{ $demande->user->email }}" selected>{{ $demande->user->email }} (@lang('trans.demandeur'))</option>
                                    @endif
                                    <option value="uniteaim@gmail.com" selected>Uniteaim (ASECNA)</option>
                                    <option value="maroufmohamedehlou@gmail.com" selected>maroufmohamedehlou@gmail.com (ASECNA)</option>
                                    <option value="anacndb@gmail.com" selected>ANAC NDB (ASECNA)</option>
                                    <option value="aimndbasecna@gmail.com" selected>AIM-NDB ASECNA (ASECNA)</option>
                                    <option value="c3iatc@gmail.com" selected>C3I ATC (C3I)</option>
                                    <option value="scheduling@terminalsholding.com" selected>Scheduling (AFROPORT)</option>
                                    <option value="e.elaoun@gmail.com" selected>e.elaoun@gmail.com (ASECNA)</option>
                                    <option value="fleurmahmoud18@gmail.com" selected>fleurmahmoud18@gmail.com (DOUANE AINO)</option>
                                    <option value="gendrimcta@gmail.com" selected>gendrimcta@gmail.com (GENDARMERIE AINO)</option>
                                    <option value="metsec18@gmail.com" selected>metsec18@gmail.com (MET)</option>
                                    <option value="secmdnmrt@gmail.com" selected>Secrétaire MDN (MDN)</option>
                                    <option value="alphabeyatt@gmail.com" selected>Ahmed Beyatt (RCC)</option>
                                    <option value="cabinet@emaa.mr" selected>Cabinet Cemaa (EMAA)</option>
                                    <option value="sasbekrin@yahoo.com" selected>sasbekrin@yahoo.com (CDT GENDARMERIE)</option>
                                    <option value="Konetah6819@gmail.com" selected>Konetah6819@gmail.com (POLICE AINO)</option>
                                    <option value="Medali2109@gmail.com" selected>Mouhamedali Ahmed (ADJ CDT AINO)</option>
                                    <option value="atarsaoe@gmail.com" selected>atarsaoe@gmail.com (ASECNA)</option>
                                </select>

                                <p class="anac-notify__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    @lang('trans.email_format_info')
                                </p>
                            </div>
                        </div>

                        {{-- Canal WhatsApp --}}
                        <div class="col-lg-6">
                            <div class="anac-notify__channel anac-notify__channel--whatsapp">
                                <div class="anac-notify__channel-head">
                                    <span class="anac-notify__channel-icon anac-notify__channel-icon--whatsapp">
                                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <p class="anac-notify__channel-title">@lang('trans.destinataires_whatsapp')</p>
                                        <p class="anac-notify__channel-count">
                                            <span id="whatsappCount-{{ $demande->id }}">0</span> @lang('trans.recipients')
                                        </p>
                                    </div>
                                </div>

                                <label class="sr-only" for="whatsapp_recipients-{{ $demande->id }}">
                                    @lang('trans.destinataires_whatsapp')
                                </label>
                                <select class="form-control whatsapp-recipients"
                                        id="whatsapp_recipients-{{ $demande->id }}"
                                        name="whatsapp_recipients[]" multiple="multiple">
                                    @if(isset($demande->user) && $demande->user->demandeur && $demande->user->demandeur->whatsapp)
                                        <option value="{{ $demande->user->demandeur->whatsapp }}" selected>{{ $demande->user->demandeur->whatsapp }} (@lang('trans.demandeur'))</option>
                                    @endif
                                </select>

                                <p class="anac-notify__hint">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    @lang('trans.whatsapp_format_info')
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Aperçu en direct, rempli par le JS de la liste. --}}
                    <div class="anac-notify__preview" id="recipientsPreview-{{ $demande->id }}" style="display: none;">
                        <p class="anac-notify__preview-title">
                            <i class="fas fa-users" aria-hidden="true"></i>
                            @lang('trans.aperçu_destinataires')
                        </p>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="anac-notify__preview-label">@lang('trans.email_recipients')</p>
                                <div id="emailPreviewList-{{ $demande->id }}" class="small"></div>
                            </div>
                            <div class="col-md-6">
                                <p class="anac-notify__preview-label">@lang('trans.whatsapp_recipients')</p>
                                <div id="whatsappPreviewList-{{ $demande->id }}" class="small"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer anac-notify__footer-wrap">
                    <div class="anac-notify__footer">
                        <p class="anac-notify__footer-hint">
                            <i class="fas fa-shield-alt" aria-hidden="true"></i>
                            @lang('trans.notification_send_hint')
                        </p>
                        <div class="anac-notify__footer-actions">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                            </button>
                            <button type="submit" class="btn anac-action anac-action--green anac-action--labelled"
                                    id="sendNotificationBtn-{{ $demande->id }}">
                                <i class="fas fa-paper-plane" aria-hidden="true"></i> @lang('trans.send_notifications')
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
