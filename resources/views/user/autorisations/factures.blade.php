<x-app-user-layout :title="__('trans.invoices')">

    @push('css')
        <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/admin/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    @endpush

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <x-anac-card-header icon="fas fa-file-invoice" :title="__('trans.autorization_paiements')" />
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table" id="paiements">
                            <thead>
                                <tr>
                                    <th>@lang('trans.ref')</th>
                                    <th>@lang('trans.creation_date')</th>
                                    <th>@lang('trans.code')</th>
                                    <th>@lang('trans.type_application')</th>
                                    <th>@lang('trans.type_flight')</th>
                                    <th>@lang('trans.method')</th>
                                    <th>@lang('trans.amount')</th>
                                    <th>@lang('trans.date')</th>
                                    <th>@lang('trans.status')</th>
                                    <th>@lang('trans.invoices')</th>
                                    <th>@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($paiementAutorisations as $paiement)
                                    <tr>
                                        <td>{{ strtoupper($paiement->reference) }}</td>
                                        <td>{{ date('d/m/Y', strtotime($paiement->created_at)) }}</td>
                                        <td><span class="badge badge-info">{{ $paiement->demande->code ?? 'N/A' }}</span></td>
                                        <td>{{ $paiement->demande->type->libelle ?? 'N/A' }}</td>
                                        <td>{{ $paiement->demande->typeVol->nom ?? 'N/A' }}</td>
                                        <td>{{ strtoupper($paiement->methode) }}</td>
                                        <td>{{ $paiement->montant_total }}</td>
                                        <td>{{ $paiement->date_paiement }}</td>
                                        <td>{{ strtoupper($paiement->statut) }}</td>
                                        <td>
                                            <a href="{{ route('user.autorisations.invoice', $paiement->id) }}"
                                               class="btn btn-warning btn-sm"
                                               target="_blank">@lang('trans.print')</a>
                                        </td>
                                        <td>
                                            @if ($paiement->statut === 'on_hold')
                                                <a href="{{ route('user.autorisations.autorisationPay', $paiement) }}"
                                                   class="btn btn-warning btn-sm">@lang('trans.pay')</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                            @lang('trans.no_payments_found')
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('script')
        <script src="{{ asset('assets/admin/plugins/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/admin/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
        <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
        <script src="{{ asset('assets/admin/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    @endpush

    @push('custom')
        <script>
            var anacDataTablesLang = {
                "processing": "@lang('trans.dt_processing')",
                "search": "@lang('trans.dt_search')",
                "lengthMenu": "@lang('trans.dt_length_menu')",
                "info": "@lang('trans.dt_info')",
                "infoEmpty": "@lang('trans.dt_info_empty')",
                "infoFiltered": "@lang('trans.dt_info_filtered')",
                "infoPostFix": "",
                "loadingRecords": "@lang('trans.dt_loading_records')",
                "zeroRecords": "@lang('trans.dt_zero_records')",
                "emptyTable": "@lang('trans.dt_empty_table')",
                "paginate": {
                    "first": "@lang('trans.dt_first')",
                    "previous": "@lang('trans.dt_previous')",
                    "next": "@lang('trans.dt_next')",
                    "last": "@lang('trans.dt_last')"
                },
                "aria": {
                    "sortAscending": "@lang('trans.dt_sort_ascending')",
                    "sortDescending": "@lang('trans.dt_sort_descending')"
                }
            };

            $(document).ready(function() {
                $('#paiements').DataTable({
                    "paging": true,
                    "lengthChange": false,
                    "searching": true,
                    "ordering": true,
                    "info": true,
                    "autoWidth": false,
                    "responsive": true,
                    "order": [[1, "desc"]],
                    "language": anacDataTablesLang
                });
            });
        </script>
    @endpush

</x-app-user-layout>
