<div class="table-wrap" tabindex="0" role="region" aria-label="{{ $label }}">
    <table class="preview-table" aria-label="{{ $label }}">
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr><td colspan="{{ count($columns) }}">{{ $message }}</td></tr>
        </tbody>
    </table>
</div>
