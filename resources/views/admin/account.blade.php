<dialog id="new-account" aria-labelledby="account-title">
    <form method="dialog"><button aria-label="Close">×</button></form>
    <h2 id="account-title">Add user</h2>
    <form method="post" action="/admin/users" class="action">
        @csrf
        @if($errors->account->any())
            <div class="profile" role="alert">{{ $errors->account->first() }}</div>
        @endif
        <label>Account type
            <select name="role" required>
                <option value="traveller">Web app user</option>
                <option value="admin" @selected(old('role')==='admin')>Admin</option>
            </select>
        </label>
        <label>Full name<input name="name" maxlength="100" value="{{ old('name') }}" required></label>
        <label>Email address<input type="email" name="email" maxlength="255" value="{{ old('email') }}" required></label>
        <label>New password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <small>Use at least 12 characters. No email will be sent.</small>
        <label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        <div class="admin-confirm" hidden>
            <p>Admins have full dashboard access, including managing bookings and creating other admins.</p>
            <label>Your current admin password<input type="password" name="current_password" autocomplete="current-password"></label>
        </div>
        <button>Create account</button>
    </form>
</dialog>
<script>
{
    const dialog = document.getElementById('new-account');
    const role = dialog.querySelector('select');
    const confirmAdmin = dialog.querySelector('.admin-confirm');
    const password = confirmAdmin.querySelector('input');
    function updateRole() {
        const admin = role.value === 'admin';
        confirmAdmin.hidden = !admin;
        password.required = admin;
        password.disabled = !admin;
        password.value = '';
    }
    role.addEventListener('change', updateRole);
    dialog.addEventListener('close', () => {
        dialog.querySelectorAll('input[type=password]').forEach(input => input.value = '');
    });
    updateRole();
    @if($errors->account->any())
        dialog.showModal();
    @endif
}
</script>
