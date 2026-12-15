<div style="text-align: center; margin: 1em 0;">
    <a style="
        background: white;
        color: #002864;
        border-radius: 4px;
        height: 40px;
        padding: 0 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    " href="{{ route('haai-redirect') }}" title="Sign in via Helmholtz AAI">
        <img src="{{ cachebust_asset('vendor/auth-haai/HIFIS_symbol_blue.svg') }}" style="
            margin-right: 10px;
            height: 60%;
        ">
        <span style="font-family: 'Inter', sans-serif;">Sign in with Helmholtz ID</span>
    </a>
    @if ($errors->has('haai-id'))
        <p class="text-danger text-center">{{ $errors->first('haai-id') }}</p>
    @endif
</div>
