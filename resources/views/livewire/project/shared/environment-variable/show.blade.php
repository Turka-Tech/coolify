@php
    $rowScope = $isSharedVariable ? 'shared' : (data_get($env, 'is_preview') ? 'preview' : 'production');
    $rowScopeLabel = $isSharedVariable ? str($type)->headline() : ($rowScope === 'preview' ? 'Preview' : 'Production');
    $canUpdate = auth()->user()?->can('update', $this->env) ?? false;
    $canEditValue = $canUpdate && !$isLocked && !$isDisabled && !$isValueHidden;
    $showValueType = !$is_redis_credential && !$isMagicVariable;
    $showInterpolation = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
    $showBuildtime = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
    $showRuntime = !$is_redis_credential && !$isMagicVariable && !$isSharedVariable;
@endphp
<div class="env-table-item" data-env-key="{{ $env->key }}"
    @if ($isSharedVariable) :style="`order: ${sharedSort === 'alphabetical' ? {{ $tableAlphabeticalOrder }} : {{ $tableCreationOrder }}}`" @endif
    x-show="(typeof envFilter === 'undefined' || envFilter === 'all' || envFilter === '{{ $rowScope }}')
        && (typeof sharedSearch === 'undefined' || @js(mb_strtolower($env->key . ' ' . ($comment ?? '') . ' ' . $rowScopeLabel)).includes(sharedSearch.trim().toLowerCase()))">
    <div class="data-table-row {{ $isSharedVariable ? 'env-table-grid-shared' : 'env-table-grid' }} {{ ! $isSharedVariable && ! $showEnvironmentType ? 'env-table-grid-no-type' : '' }}">
        <div class="flex min-w-0 items-center gap-2">
            @if ($isLocked)
                <svg class="size-3.5 shrink-0 text-neutral-400 dark:text-fg-faint" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2">
                        <path d="M5 13a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6z" />
                        <path d="M11 16a1 1 0 1 0 2 0a1 1 0 0 0-2 0m-3-5V7a4 4 0 1 1 8 0v4" />
                    </g>
                </svg>
            @endif
            <button type="button" data-env-name-trigger
                class="env-key-label min-w-0 truncate text-left font-mono text-[13px] text-black dark:text-fg"
                title="{{ $env->key }}"
                @click="$el.closest('.data-table-row').querySelector('[data-env-settings-trigger]').click()">
                {{ $env->key }}
            </button>
            @if (! $isSharedVariable && filled($comment))
                <x-helper :helper="e($comment)" />
            @endif
            @if ($is_really_required)
                <span class="table-badge table-badge-danger shrink-0">Required</span>
            @endif
            @if ($composeInfo)
                <span class="table-badge shrink-0"
                    title="Used by Compose services: {{ implode(', ', $composeInfo['services']) }}">Used by Compose</span>
            @endif
        </div>
        @if (! $isSharedVariable)
            @if ($isMagicVariable)
                <span class="env-managed-desktop data-table-cell-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
            @else
                <span class="env-managed-desktop data-table-cell-dash">-</span>
            @endif
        @endif
        @if ($showEnvironmentType)
            <div class="env-type-desktop text-[13px] text-neutral-500 dark:text-fg-dim">{{ $rowScopeLabel }}</div>
        @endif
        @if ($isSharedVariable)
            <div class="min-w-0 truncate text-[13px] text-neutral-500 dark:text-fg-dim"
                @if ($comment) title="{{ $comment }}" @endif>
                {{ $comment ?: '-' }}
            </div>
        @endif
        @if ($isSharedVariable)
            @if ($is_multiline)
                <span class="data-table-cell-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
            @else
                <span class="data-table-cell-dash">-</span>
            @endif
        @else
            @foreach ([$is_literal, $is_multiline, $is_buildtime && !$is_redis_credential, $is_runtime && !$is_redis_credential] as $flag)
                @if ($flag)
                    <span class="data-table-cell-check">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor" class="size-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </span>
                @else
                    <span class="data-table-cell-dash">-</span>
                @endif
            @endforeach
        @endif
        <div class="flex items-center justify-end gap-0.5 justify-self-end">
            @if ($this->connectLink)
                <a href="{{ $this->connectLink }}" class="icon-button shrink-0"
                    title="Connect {{ $key }} to resources" aria-label="Connect {{ $key }} to resources">
                    <x-reicon name="link" class="size-3.5" />
                </a>
            @endif
            {{-- The saved value stays hidden in the editor. --}}
            <x-modal-input title="Edit environment variable" :closeOutside="false" :wireIgnore="false"
                wireOpen="editorOpen"
                @environment-variable-updated.window="if ($event.detail.envId === {{ (int) $env->id }}) modalOpen = false">
                <x-slot:content>
                    <button type="button" data-env-settings-trigger class="icon-button shrink-0"
                        title="Edit environment variable" aria-label="Edit environment variable">
                        <x-reicon name="settings" class="size-3.5" />
                    </button>
                </x-slot:content>

                <form wire:submit="submit" class="flex w-full flex-col gap-4">
                    <div class="grid items-end gap-4 sm:grid-cols-2">
                        <x-forms.input id="key" label="Name" :required="$is_redis_credential"
                            :disabled="!$canEditValue || $is_redis_credential || $composeInfo !== null" />
                        <x-forms.input id="comment" label="Comment" placeholder="Optional note"
                            helper="Add a note to document what this environment variable is used for." maxlength="256"
                            :disabled="!$canUpdate" />
                    </div>

                    <div class="w-full">
                        <label for="{{ $this->getId() }}-hidden-value" class="mb-1 flex items-center gap-1 text-sm font-medium">
                            Value
                            @if ($is_redis_credential)
                                <x-highlighted text="*" />
                            @endif
                        </label>
                        <input id="{{ $this->getId() }}-hidden-value" disabled type="text" value="********"
                            class="input w-full italic !text-neutral-500 dark:!text-neutral-500" />
                    </div>

                    @if ($legacyEscapingChangesValue)
                        <x-callout type="warning" title="Old escaping">
                            This variable was saved before Coolify passed exact values, so the container gets a
                            changed value (for example, with extra backslashes or quotes). To pass the exact value,
                            delete this variable and add it again, then restart. If a database already uses this
                            value as a password, update the password in the database too.
                        </x-callout>
                    @endif

                    @if ($is_shared)
                        <div class="w-full">
                            <label for="{{ $this->getId() }}-hidden-resolved-value" class="mb-1 flex items-center gap-1 text-sm font-medium">Resolved value</label>
                            <input id="{{ $this->getId() }}-hidden-resolved-value" disabled type="text" value="********"
                                class="input w-full italic !text-neutral-500 dark:!text-neutral-500" />
                        </div>
                    @endif
                    @if ($composeInfo)
                        <x-callout type="info" title="Used by Docker Compose">
                            Used by: {{ implode(', ', $composeInfo['services']) }}.
                            @if ($composeInfo['default'] !== null)
                                Compose default: ********.
                            @endif
                            @if ($composeInfo['required'])
                                Compose requires this variable to have a value.
                            @endif
                        </x-callout>
                    @endif

                    @if ($showValueType || $showInterpolation || $showBuildtime || $showRuntime)
                        <div
                            class="grid gap-4 border-t border-neutral-200 pt-4 dark:border-white/[0.07] sm:grid-cols-2">
                            @if ($showValueType)
                                <x-forms.listbox id="is_multiline" htmlId="{{ $this->getId() }}-is_multiline" label="Value type" :live="true" :options="[
                                    ['value' => false, 'label' => 'Single line'],
                                    ['value' => true, 'label' => 'Multiline'],
                                ]"
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showInterpolation)
                                <x-forms.listbox id="is_literal" htmlId="{{ $this->getId() }}-is_literal" label="Interpolation" :options="[
                                    ['value' => false, 'label' => 'Interpolate $VARIABLES'],
                                    ['value' => true, 'label' => 'Literal (keep $ characters as-is)'],
                                ]"
                                    helper="Literal means $VARIABLES in the value is kept as the actual characters '$VARIABLES' instead of being resolved from another variable. Useful when your value contains a $ sign."
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showBuildtime)
                                <x-forms.listbox id="is_buildtime" htmlId="{{ $this->getId() }}-is_buildtime" label="Build time" :options="[
                                    ['value' => true, 'label' => 'Available during build (a change needs a rebuild)'],
                                    ['value' => false, 'label' => 'Not available during build'],
                                ]"
                                    helper="Make this variable available during the Docker build process. Useful for build secrets and dependencies.<br><br>A change to a build-time variable needs a new build, because the variable can change the image. A restart cannot apply it. Select <b>Not available during build</b> when only the running application reads the variable. Then a restart applies a change."
                                    :disabled="! $canUpdate" />
                            @endif
                            @if ($showRuntime)
                                <x-forms.listbox id="is_runtime" htmlId="{{ $this->getId() }}-is_runtime" label="Runtime" :options="[
                                    ['value' => true, 'label' => 'Available in the container'],
                                    ['value' => false, 'label' => 'Not available in the container'],
                                ]" helper="Make this variable available in the running container at runtime."
                                    :disabled="! $canUpdate" />
                            @endif
                        </div>
                    @endif

                    @if (!$isSharedVariable)
                        <x-environment-variable-warning :problematic-variables="$problematicVariables" />
                    @endif

                    @if ($canUpdate || auth()->user()?->can('delete', $this->env))
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                            <div data-environment-variable-delete-action>
                                @can('delete', $this->env)
                                    @if (!$isMagicVariable)
                                        <x-modal-confirmation title="Confirm Environment Variable Deletion?" isErrorButton
                                            buttonTitle="Delete" submitAction="delete"
                                            :actions="['The selected environment variable will be permanently deleted.']"
                                            confirmationText="{{ $key }}"
                                            confirmationLabel="Please confirm the execution of the actions by entering the Environment Variable Name below"
                                            shortConfirmationLabel="Environment Variable Name" :confirmWithPassword="false"
                                            step2ButtonText="Permanently Delete" />
                                    @endif
                                @endcan
                            </div>
                            <div class="ml-auto flex flex-wrap gap-2" data-environment-variable-update-actions>
                                @if ($this->connectLink)
                                    <a href="{{ $this->connectLink }}" class="button" title="Add this variable to resources, and see which resources use it">
                                        <x-reicon name="link" class="size-3.5" />
                                        Connect to resources
                                    </a>
                                @endif
                                @if ($canUpdate && !$isLocked && !$isMagicVariable)
                                    <div wire:key="env-lock-action-{{ $env->id }}">
                                        <x-modal-confirmation title="Lock Environment Variable?" buttonTitle="Lock"
                                            submitAction="lock"
                                            :actions="['The value will be marked as a locked secret and remain hidden.', 'You cannot view or replace it in this editor, and you cannot unlock this variable.']"
                                            :confirmWithText="false" :confirmWithPassword="false" step2ButtonText="Lock" />
                                    </div>
                                @endif
                                @if ($canUpdate && !$isDisabled)
                                    <fieldset disabled wire:dirty.attr.remove="disabled">
                                        <x-forms.button type="submit" isHighlighted wire:target="submit">
                                            Update variable
                                        </x-forms.button>
                                    </fieldset>
                                @endif
                            </div>
                        </div>
                    @endif
                </form>
            </x-modal-input>
        </div>
    </div>
</div>
