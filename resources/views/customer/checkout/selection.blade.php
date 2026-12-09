@if (isset($selection['cart_selection']))
    <input type="hidden" name="cart_selection" value="1">
@endif
@foreach ($selection['item_ids'] ?? [] as $id)
    <input type="hidden" name="item_ids[]" value="{{ $id }}">
@endforeach
@if (isset($selection['buy_now_sku']))
    <input type="hidden" name="buy_now_sku" value="{{ $selection['buy_now_sku'] }}">
    <input type="hidden" name="buy_now_qty" value="{{ $selection['buy_now_qty'] }}">
@endif
