                    <div class="card">
                        <x-anac-card-header icon="fas fa-id-card">
                            @lang('trans.license')
                        </x-anac-card-header>

                        <div class="card-body">
                            <form id="licenceForm" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" value="{{ $id }}" id="licence_demande_id" name="demande_id">
                                <div class="row">
                                    <div class="col-lg-3">
                                        <div class="form-group">
                                            <label for="num_licence">@lang('trans.license_number')</label>
                                            <input type="text" class="form-control" id="num_licence" name="num_licence">
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="form-group">
                                            <label for="date_licence">@lang('trans.license_date')</label>
                                            <input type="date" class="form-control" id="date_licence"
                                                name="date_licence">
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="form-group">
                                            <label for="autorite_id">@lang('trans.authority')</label>
                                            <select class="form-control select2" id="autorite_id" name="autorite_id">
                                                @foreach ($autorites as $autorite)
                                                    <option value="{{ $autorite->id }}">{{ $autorite->libelle }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-2">
                                        <div class="form-group">
                                            <label for="lieu_delivrance">@lang('trans.location')</label>
                                            <input type="text" class="form-control" id="lieu_delivrance"
                                                name="lieu_delivrance">
                                        </div>
                                    </div>
                                    <div class="col-lg-3">
                                        <div class="form-group">
                                            <label for="licence_document">@lang('trans.proof')</label>
                                            <input type="file" class="form-control" id="licence_document" name="document"
                                                accept="application/pdf">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-lg-12">
                                        <button type="submit" class="anac-btn anac-btn--primary float-right">
                                            <i class="fas fa-plus"></i> @lang('trans.send')
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <br>

                            @isset($licence_demandeurs)
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered" id="licenceTable">
                                            <thead>
                                                <tr>
                                                    <th>@lang('trans.license_date')</th>
                                                    <th>@lang('trans.license_number')</th>
                                                    <th>@lang('trans.authority')</th>
                                                    <th>@lang('trans.location')</th>
                                                    <th>@lang('trans.proof')</th>

                                                    <th>@lang('trans.actions')</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($licence_demandeurs as $licence_demandeur)
                                                    <tr>
                                                        <td>{{ $licence_demandeur->date_licence }}</td>
                                                        <td>{{ $licence_demandeur->num_licence }}</td>
                                                        <td>{{ $licence_demandeur->autorite->libelle }}</td>
                                                        <td>{{ $licence_demandeur->lieu_delivrance }}</td>
                                                        <td>
                                                            @if ($licence_demandeur->document)
                                                                <button class="btn btn-sm anac-action anac-action--blue" data-toggle="tooltip" title="@lang('trans.view')" aria-label="@lang('trans.view')"
                                                                    onclick="openPdfModal('{{ asset('/uploads/' . $licence_demandeur->document) }}')"><i
                                                                        class="fas fa-eye"></i></button>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if (auth()->user()->can('modifierElement', [$demande, $licence_demandeur]))
                                                                <button class="btn btn-sm anac-action anac-action--yellow edit-licence"
                                                                    data-id="{{ $licence_demandeur->id }}" title="@lang('trans.edit')" data-toggle="tooltip" aria-label="@lang('trans.edit')"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                                            @endif
                                                            <button class="btn btn-sm anac-action anac-action--red delete-licence"
                                                                data-id="{{ $licence_demandeur->id }}" title="@lang('trans.destroy')" data-toggle="tooltip" aria-label="@lang('trans.destroy')"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endisset
                        </div>
                    </div>
