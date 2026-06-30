<div>
    <x-input-label for="current_password" :value="__('Current Password')" />
    <x-text-input id="current_password" name="current_password" type="password"
        class="mt-1 block w-full" />
    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
</div>
