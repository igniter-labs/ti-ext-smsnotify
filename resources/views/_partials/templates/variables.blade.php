@php
    $variables = \Igniter\System\Models\MailTemplate::getVariableOptions();
@endphp
<div class="w-100 flex-column">
    <label class="sr-only">
        @lang('igniter::system.mail_templates.text_variables')
    </label>
    <select
        class="form-select"
        autocomplete="off"
        onchange="document.querySelectorAll('#sms-variables > div').forEach((el) => el.style.display = el.id === 'sms-variables-'+this.value ? '' : 'none')"
    >
        @foreach($variables as $groupName => $vars)
            <option
                value="{{ str_slug($groupName) }}"
                {!! $loop->first ? 'selected="selected"' : '' !!}
            >@lang($groupName)</option>
        @endforeach
    </select>
    <div
        id="sms-variables"
        class="card card-body bg-white mt-2"
    >
        <p class="small">@lang('igniter::system.mail_templates.help_variables')</p>
        @foreach($variables as $groupName => $vars)
            <div
                id="sms-variables-{{ str_slug($groupName) }}"
                style="display: {{ $loop->first ? 'block' : 'none' }};"
            >
                @foreach($vars as $variable => $label)
                    <span
                        class="badge border mb-2 text-muted text-draggable"
                        title="{{ __($label) }}"
                        style="font-size: 100%;"
                        draggable="true"
                        ondragstart="event.dataTransfer.setData('text/plain', event.target.innerText)"
                    >{{ $variable }}</span>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
