@extends('layouts.pos') @section('title',$type==='remnant'?'Remnant POS':'Main POS') @section('content')
@php
if($type==='main'){$catalog=$items->map(fn($p)=>['key'=>'p'.$p->id,'product_id'=>$p->id,'name'=>$p->name,'sku'=>$p->sku,'barcode'=>$p->barcode,'category_id'=>$p->category_id,'colour'=>$p->colour,'stock'=>(float)($p->balances->first()?->quantity??0),'is_favorite'=>(bool)$p->is_favorite,'favorite_order'=>(int)$p->favorite_order,'units'=>$p->productUnits->where('can_sell',true)->map(fn($u)=>['unit_id'=>$u->unit_id,'name'=>$u->unit->name,'symbol'=>$u->unit->symbol,'rate'=>(float)$u->conversion_rate,'price'=>(float)($u->main_price ?? ($p->main_selling_price * $u->conversion_rate))])->values()])->values();}
else{$catalog=$items->map(fn($r)=>['key'=>'r'.$r->id,'product_id'=>$r->product_id,'remnant_id'=>$r->id,'name'=>$r->product->name,'sku'=>$r->product->sku,'barcode'=>$r->barcode,'category_id'=>$r->product->category_id,'colour'=>$r->product->colour,'remnant_no'=>$r->remnant_no,'stock'=>(float)$r->remaining_base_quantity,'cost'=>(float)$r->cost_per_base_unit,'normal_price'=>(float)$r->normal_price,'is_favorite'=>(bool)$r->product->is_favorite,'favorite_order'=>(int)$r->product->favorite_order,'units'=>[['unit_id'=>$r->unit_id,'name'=>$r->unit->name,'symbol'=>$r->unit->symbol,'rate'=>(float)$r->conversion_rate,'price'=>(float)$r->remnant_price]],'display_qty'=>(float)$r->remaining_quantity])->values();}
@endphp
@push('styles')
<style>
/* Deployment-safe POS layout: works even when Vite cannot be rebuilt on the server. */
@media (min-width: 1024px) and (max-width: 1279px) {
    .pos-workspace { grid-template-columns: minmax(0, 1fr) 450px !important; }
}
@media (min-width: 1280px) and (max-width: 1535px) {
    .pos-workspace { grid-template-columns: minmax(0, 1fr) 550px !important; }
    .pos-product-grid { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
}
@media (min-width: 1536px) {
    .pos-workspace { grid-template-columns: minmax(0, 1fr) 650px !important; }
    .pos-product-grid { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
}
</style>
@endpush
<div x-data="{ cartOpen: false }">
<div x-data='pos(@json($catalog),"{{ $type }}", @json($methods))' class="pos-shell -m-3 sm:-m-4 lg:-m-6" :class="cartOpen && 'cart-open'" @keydown.window="handleKey($event)">
 <div class="border-b {{ $type==='remnant'?'border-amber-300 bg-amber-50':'border-slate-200 bg-white' }} px-4 py-4 lg:px-7"><div class="flex flex-wrap items-center gap-4"><div class="mr-auto"><div class="flex items-center gap-2"><span class="badge {{ $type==='remnant'?'bg-amber-200 text-amber-900':'bg-teal/10 text-teal' }}">{{ $type==='remnant'?'CLEARANCE':'MAIN INVENTORY' }}</span><h1 class="font-serif text-2xl text-ink">{{ $type==='remnant'?'Remnant / Cut-Piece Sale':'Main Point of Sale' }}</h1></div><p class="mt-1 text-xs text-slate-500">{{ $type==='remnant'?'Below-cost sales are allowed and reported as losses.':'Only main inventory can be sold here.' }}</p></div><div class="relative w-full md:w-96"><input class="w-full pl-4" x-model="search" @input.debounce.300ms="autoAddUnique()" @keydown.enter.prevent="addUniqueSearch()" placeholder="Search name, SKU or scan barcode…" aria-label="Product search" autocomplete="off" autofocus><span class="absolute right-3 top-2.5 text-slate-400">⌕</span></div></div></div>
 <div x-show="editInvoiceNo" class="bg-indigo-50 border-b border-indigo-100 px-4 py-2 text-indigo-700 flex items-center justify-between" style="display: none;" x-cloak>
    <div class="flex items-center gap-2 font-medium">
        <i class="ti ti-edit"></i> Editing Sale: <span x-text="editInvoiceNo"></span>
    </div>
    <div class="text-xs">Any changes will retroactively adjust this sale and the related ledgers.</div>
 </div>
 <div class="pos-workspace grid min-h-[calc(100vh-145px)] lg:grid-cols-[1fr_450px] xl:grid-cols-[1fr_550px] 2xl:grid-cols-[1fr_650px]"><section class="p-4 lg:p-6"><div class="mb-4 flex gap-2 overflow-x-auto pb-1"><button class="btn whitespace-nowrap" :class="category===''?'bg-ink text-white':'bg-white text-slate-600'" @click="category=''">All fabrics</button>@foreach($categories as $c)<button class="btn whitespace-nowrap bg-white text-slate-600" :class="category==='{{ $c->id }}'&&'!bg-ink !text-white'" @click="category='{{ $c->id }}'">{{ $c->name }}</button>@endforeach <button type="button" class="btn whitespace-nowrap bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-100 ml-auto" @click="openManageFavorites()"><i class="ti ti-star-filled mr-1"></i>Manage Favorites</button></div>
 <div class="pos-product-grid grid gap-3 grid-cols-2 md:grid-cols-3 xl:grid-cols-4"><template x-for="item in filtered" :key="item.key"><button type="button" @click="add(item)" class="card group p-4 text-left transition hover:-translate-y-0.5 hover:border-teal/30 hover:shadow-md"><div class="mb-4 flex h-28 relative items-center justify-center rounded-xl" :class="type==='remnant'?'bg-amber-50':'bg-gradient-to-br from-sand/60 to-teal/5'"><div x-show="item.is_favorite" @click.stop="openManageFavorites()" class="absolute top-2.5 right-2.5 text-amber-400 hover:text-amber-500 hover:scale-110 transition cursor-pointer"><i class="ti ti-star-filled drop-shadow-sm text-lg"></i></div><div class="text-center"><div class="font-serif text-4xl text-slate-300" x-text="item.name.charAt(0)"></div><div x-show="item.remnant_no" class="mt-2 rounded-md bg-amber-200 px-2 py-0.5 text-[10px] font-bold text-amber-900" x-text="item.remnant_no"></div></div></div><div class="flex justify-between gap-2"><div><div class="font-semibold break-words" x-text="item.name"></div><div class="text-xs text-slate-400"><span x-text="item.sku"></span><span x-show="item.colour"> · <span x-text="item.colour"></span></span></div></div><div class="text-right"><div class="font-bold text-teal">Rs. <span x-text="money(unitPrice(item))"></span></div><div class="text-[10px] text-slate-400">per <span x-text="unitSymbol(item)"></span></div></div></div><div class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-xs"><span class="text-slate-400">Available</span><strong x-text="availabilityLabel(item)"></strong></div><div x-show="type==='remnant'" class="mt-2 flex justify-between text-xs"><span class="text-slate-400 line-through">Normal Rs.<span x-text="money(item.normal_price)"></span></span><span class="font-semibold text-amber-700" x-text="item.cost>item.units[0].price?'May report loss':'Clearance'"></span></div></button></template></div><div x-show="filtered.length===0" class="py-24 text-center text-slate-400">No matching stock found.</div></section>
 <aside class="border-l border-slate-200 bg-white"><div class="border-b border-slate-100 p-5"><div class="flex items-center justify-between"><h2 class="font-serif text-2xl text-ink">Current cart</h2><div class="flex items-center gap-3"><button type="button" class="text-xs font-semibold text-amber-500 hover:text-amber-600" @click="showHeldBillsModal=true" x-show="heldBills.length > 0" x-cloak><i class="ti ti-receipt"></i> <span x-text="'Held Bills (' + heldBills.length + ')'"></span></button><button type="button" class="text-xs font-semibold text-red-500" @click="clearCart()" x-show="cart.length">Clear</button></div></div><div x-show="paymentError && !showPaymentModal" class="mt-4 rounded-lg bg-red-100 p-3 text-sm font-semibold text-red-700" x-text="paymentError" style="display:none;"></div><div class="mt-4"><div class="flex justify-between items-center mb-1"><label class="mb-0">Customer</label><button type="button" @click="addCustomerModal=true" class="text-xs font-bold text-indigo-500 hover:text-indigo-700 flex items-center gap-1"><i class="ti ti-plus"></i> New</button></div><select class="w-full" name="customer_id" x-model="customer"><option value="">Walk-in / cash sale</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} {{ $c->mobile?'· '.$c->mobile:'' }}</option>@endforeach</select></div></div>
 <div class="max-h-[42vh] min-h-48 overflow-y-auto p-4">
    <template x-for="(line,i) in cart" :key="line.lineKey">
        <div class="mb-2 flex items-center justify-between rounded-xl border border-slate-100 p-1.5 sm:p-2 hover:bg-slate-50 transition">
            <input type="hidden" :name="itemFieldName(i, 'product_id')" :value="line.product_id">
            <input type="hidden" :name="itemFieldName(i, 'remnant_id')" :value="line.remnant_id||''">
            
            <div class="flex-1 cursor-pointer pr-1 sm:pr-2 min-w-0 flex items-start gap-2" @click="openEditModal(i)">
                <div class="text-sm font-bold text-slate-400 mt-0.5" x-text="(i + 1) + '.'"></div>
                <div class="min-w-0 flex-1">
                    <div class="text-base font-bold text-ink truncate" x-text="line.name" :title="line.name"></div>
                    <div class="flex flex-wrap items-center gap-1 sm:gap-2 mt-1 text-[10px] sm:text-[11px] text-slate-500">
                        <span class="truncate" x-text="line.remnant_no||line.sku"></span>
                        <span x-show="line.discount_value > 0" class="whitespace-nowrap rounded bg-amber-100 px-1 font-semibold text-amber-700" x-text="line.discount_type === 'percentage' ? line.discount_value + '% OFF' : 'Rs.' + money(line.discount_value) + ' OFF'"></span>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                <div class="w-12 sm:w-20">
                    <select class="w-full !px-1 sm:!px-2 !py-1 text-[10px] sm:text-xs h-7 sm:h-8 bg-white" :name="itemFieldName(i, 'unit_id')" x-model.number="line.unit_id" @change="unitChanged(line)">
                        <template x-for="u in line.units"><option :value="u.unit_id" x-text="u.symbol"></option></template>
                    </select>
                </div>
                <div class="w-14 sm:w-20">
                    <input class="w-full !px-1 sm:!px-2 !py-1 text-[10px] sm:text-xs h-7 sm:h-8" type="number" min="0.000001" step="0.000001" :max="line.maxDisplay" :name="itemFieldName(i, 'quantity')" x-model.number="line.quantity" required>
                </div>
                <div class="w-16 sm:w-24 text-right cursor-pointer" @click="openEditModal(i)">
                    <div class="truncate text-xs sm:text-sm font-bold text-ink">Rs. <span x-text="money(lineTotal(line))"></span></div>
                    <div class="truncate text-[9px] sm:text-[10px] text-slate-400">@ <span x-text="money(line.price)"></span></div>
                </div>
                <button type="button" class="text-red-400 hover:text-red-600 p-1 shrink-0" @click="removeCartLine(i)">
                    ✕
                </button>
            </div>
        </div>
    </template>
    <div x-show="cart.length===0" class="py-14 text-center">
        <div class="text-4xl text-slate-200">◫</div>
        <p class="mt-2 text-sm text-slate-400">Choose an item to begin</p>
    </div>
 </div>
 <div class="border-t border-slate-100 bg-white p-5"><div class="space-y-3 text-sm font-semibold"><div class="flex justify-between text-slate-700"><span>Items</span><span x-text="cart.length"></span></div><div class="flex justify-between text-slate-700"><span>Subtotal</span><span>Rs <span x-text="money(subtotal)"></span></span></div><div class="flex justify-between text-slate-700"><span>Taxable Amount</span><span>Rs 0.00</span></div><div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-bold text-ink"><span>Payable</span><span>Rs <span x-text="money(total)"></span></span></div></div><div class="mt-4 flex items-center gap-2"><label class="flex items-center gap-1 text-sm"><input type="radio" x-model="globalDiscountType" value="fixed"> Fixed</label><label class="flex items-center gap-1 text-sm"><input type="radio" x-model="globalDiscountType" value="percentage"> %</label><input class="w-full !px-3" type="number" min="0" step="0.01" x-model.number="globalDiscountValue"></div><button type="button" @click="duePay()" class="mt-4 w-full rounded-xl border border-amber-200 bg-amber-50 py-3 font-semibold text-amber-700 transition hover:bg-amber-100" :disabled="submitting"><span x-text="submitting?'Processing...':'Due & Print (No Payment)'"></span></button><div class="mt-4 grid grid-cols-4 gap-2"><button type="button" @click="clearCart()" class="rounded-xl border border-red-100 bg-red-50 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-100">Clear</button><button type="button" @click="holdCart()" class="rounded-xl border border-amber-100 bg-amber-50 py-2.5 text-xs font-bold text-amber-600 transition hover:bg-amber-100">Hold (F6)</button><button type="button" @click="quickPay()" class="rounded-xl bg-emerald-400 py-2.5 text-xs font-bold text-white transition hover:bg-emerald-500">Quick (F10)</button><button type="button" @click="openPaymentModal()" class="rounded-xl bg-indigo-400 py-2.5 text-xs font-bold text-white transition hover:bg-indigo-500">Pay (F4)</button></div></div>
 </aside></div>

 <div class="fixed inset-0 z-30 bg-slate-950/45 lg:hidden" x-show="cartOpen" x-cloak @click="cartOpen=false"></div>
 <button type="button" class="fixed right-4 top-16 z-[60] grid h-11 w-11 place-items-center rounded-full bg-white text-xl font-bold text-slate-600 shadow-xl lg:hidden" x-show="cartOpen" x-cloak @click="cartOpen=false" aria-label="Close cart">✕</button>
 <button type="button" class="fixed inset-x-3 bottom-3 z-30 flex min-h-14 items-center justify-between rounded-2xl bg-ink px-5 text-white shadow-2xl lg:hidden" x-show="!cartOpen" @click="cartOpen=true" aria-label="Open cart">
    <span class="flex items-center gap-3"><span class="grid h-8 min-w-8 place-items-center rounded-full bg-teal px-2 text-sm font-bold" x-text="cart.length"></span><span class="font-semibold">View cart</span></span>
    <strong>Rs. <span x-text="money(total)"></span></strong>
 </button>
 
 <div x-show="addCustomerModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm" style="display: none;" x-cloak>
    <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl" @click.away="addCustomerModal=false">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h2 class="text-xl font-medium text-slate-700">Add Customer</h2>
            <button type="button" @click="addCustomerModal=false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">✕</button>
        </div>
        <div class="p-6">
            <div x-show="addCustomerError" class="mb-4 rounded-lg bg-red-100 p-3 text-sm font-semibold text-red-700" x-text="addCustomerError" style="display:none;"></div>
            <div class="mb-4">
                <label class="block text-sm font-bold text-slate-700 mb-2">Name *</label>
                <input type="text" class="w-full" x-model="newCust.name" placeholder="Customer Name">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold text-slate-700 mb-2">Mobile Number</label>
                <input type="text" class="w-full" x-model="newCust.mobile" placeholder="07XXXXXXXX">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-bold text-slate-700 mb-2">Email</label>
                <input type="email" class="w-full" x-model="newCust.email" placeholder="email@example.com">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-bold text-slate-700 mb-2">Opening Due (Optional)</label>
                <input type="number" step="0.01" min="0" class="w-full" x-model="newCust.opening_balance" placeholder="0.00">
            </div>
            <button type="button" @click="saveNewCustomer()" class="w-full rounded-lg bg-indigo-500 py-3 font-bold text-white transition hover:bg-indigo-600" :disabled="savingCustomer"><span x-text="savingCustomer ? 'Saving...' : 'Save Customer'"></span></button>
        </div>
    </div>
 </div>

 <div x-show="showPaymentModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm" style="display: none;"><div class="w-full max-w-4xl overflow-hidden rounded-xl bg-white shadow-2xl" @click.away="showPaymentModal=false"><div class="flex items-center justify-between border-b border-slate-100 px-6 py-4"><h2 class="text-xl font-medium text-slate-700">Payment</h2><button type="button" @click="showPaymentModal=false" class="text-slate-400 hover:text-slate-600">✕</button></div><div x-show="paymentError" class="mx-6 mt-4 rounded-lg bg-red-100 p-3 text-sm font-semibold text-red-700" x-text="paymentError" style="display:none;"></div><div class="flex max-h-[70vh] overflow-y-auto"><div class="flex-1 p-6"><div class="mb-4 text-sm font-semibold text-slate-700">Advance Balance: Rs 0.00</div><div class="mb-6 rounded-xl bg-slate-100 p-4"><template x-for="(row, i) in paymentRows" :key="i"><div><div class="mb-4 flex gap-4"><div class="flex-1"><label class="mb-1 block text-sm font-bold">Amount:*</label><div class="relative"><span class="absolute left-3 top-2.5 text-slate-500">💵</span><input type="number" step="0.01" class="w-full pl-10" x-model.number="row.amount" placeholder="0.00" required></div></div><div class="flex-1"><label class="mb-1 block text-sm font-bold">Payment Method:*</label><div class="relative"><span class="absolute left-3 top-2.5 text-slate-500">💵</span><select class="w-full pl-10" x-model="row.method_id" required><option value="">Select Method</option>@foreach($methods as $m)@if($m->code!=='credit_due')<option value="{{ $m->id }}">{{ $m->name }}</option>@endif @endforeach</select></div></div></div><div class="mb-4 grid grid-cols-2 gap-4" x-show="methodIsCheque(row.method_id)"><div><label class="mb-1 block text-sm font-bold">Cheque No.*</label><input type="text" class="w-full" x-model="row.cheque_number" :required="methodIsCheque(row.method_id)"></div><div><label class="mb-1 block text-sm font-bold">Bank*</label><input type="text" class="w-full" x-model="row.bank" :required="methodIsCheque(row.method_id)"></div><div class="col-span-2"><label class="mb-1 block text-sm font-bold">Cheque Date*</label><input type="date" class="w-full" x-model="row.cheque_date" :required="methodIsCheque(row.method_id)"></div></div><div class="mb-4"><label class="mb-1 block text-sm font-bold">Payment note:</label><textarea class="w-full" rows="3" x-model="row.note"></textarea></div><div x-show="paymentRows.length > 1" class="mb-4 text-right"><button type="button" @click="removePaymentRow(i)" class="text-sm font-bold text-red-500 hover:underline">Remove Row</button></div><hr class="my-4 border-slate-200" x-show="i < paymentRows.length - 1"></div></template><button type="button" @click="addPaymentRow()" class="w-full rounded-lg bg-indigo-500 py-2.5 font-bold text-white transition hover:bg-indigo-600">Add Payment Row</button></div><div class="flex gap-4"><div class="flex-1"><label class="mb-1 block text-sm font-bold">Sell note:</label><textarea class="w-full" rows="4" name="sell_note" x-model="sellNote" placeholder="Sell note"></textarea></div><div class="flex-1"><label class="mb-1 block text-sm font-bold">Staff note:</label><textarea class="w-full" rows="4" name="staff_note" x-model="staffNote" placeholder="Staff note"></textarea></div></div></div><div class="w-64 bg-[#ff851b] p-6 text-white"><div class="mb-6"><div class="text-sm font-medium opacity-90">Total Items:</div><div class="text-2xl font-bold" x-text="cart.length.toFixed(2)"></div><div class="mt-4 border-b border-white/20"></div></div><div class="mb-6"><div class="text-sm font-medium opacity-90">Total Payable:</div><div class="text-2xl font-bold">Rs <span x-text="money(total)"></span></div><div class="mt-4 border-b border-white/20"></div></div><div class="mb-6"><div class="text-sm font-medium opacity-90">Total Paying:</div><div class="text-2xl font-bold">Rs <span x-text="money(totalPaying)"></span></div><div class="mt-4 border-b border-white/20"></div></div><div class="mb-6"><div class="text-sm font-medium opacity-90">Change Return:</div><div class="text-2xl font-bold">Rs <span x-text="money(changeReturn)"></span></div><div class="mt-4 border-b border-white/20"></div></div><div><div class="text-sm font-medium opacity-90">Balance:</div><div class="text-2xl font-bold">Rs <span x-text="money(balance)"></span></div></div></div></div><div class="flex justify-end gap-2 border-t border-slate-100 bg-white p-4"><button type="button" @click="showPaymentModal=false" class="rounded-lg bg-slate-700 px-6 py-2.5 font-bold text-white transition hover:bg-slate-800">Close</button><button type="button" @click="submitSale()" class="rounded-lg bg-indigo-500 px-6 py-2.5 font-bold text-white transition hover:bg-indigo-600" :disabled="submitting"><span x-text="submitting?'Processing...':'Finalize Payment'"></span></button></div></div></div>
 
 <div x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm" style="display: none;" x-cloak>
    <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl" @click.away="closeEditModal()">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h2 class="text-xl font-medium text-slate-700">Edit Line Item</h2>
            <button type="button" @click="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">✕</button>
        </div>
        <template x-if="editingLineIndex !== null && cart[editingLineIndex]">
            <div class="p-6">
                <div class="mb-5">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Unit Price</label>
                    <div class="relative">
                        <span class="absolute left-3 top-2.5 text-slate-500">Rs.</span>
                        <input type="number" step="0.0001" min="0" class="w-full pl-10" x-model.number="cart[editingLineIndex].price">
                    </div>
                </div>
                
                <div class="mb-5">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Discount Type</label>
                    <div class="flex gap-6">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" value="fixed" x-model="cart[editingLineIndex].discount_type"> 
                            <span class="text-sm font-semibold">Fixed Amount (Rs.)</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" value="percentage" x-model="cart[editingLineIndex].discount_type"> 
                            <span class="text-sm font-semibold">Percentage (%)</span>
                        </label>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Discount Value</label>
                    <input type="number" step="0.01" min="0" class="w-full" x-model.number="cart[editingLineIndex].discount_value">
                </div>
                
                <button type="button" @click="closeEditModal()" class="w-full rounded-lg bg-indigo-500 py-3 font-bold text-white transition hover:bg-indigo-600">Done</button>
            </div>
        </template>
    </div>
 </div> 
 <form id="checkout-form" method="post" action="{{ route('pos.checkout') }}" style="display:none;">@csrf<input type="hidden" name="sale_type" value="{{ $type }}"><input type="hidden" name="store_id" value="{{ $store->id }}"><input type="hidden" name="idempotency_key" :value="token"><input type="hidden" name="customer_id" :value="customer"><input type="hidden" name="notes" :value="sellNote"><input type="hidden" name="staff_note" :value="staffNote"><input type="hidden" name="edit_sale_id" :value="editSaleId"></form>
 <div x-show="manageFavoritesModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
     <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]" @click.outside="manageFavoritesModal=false">
         <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
             <h2 class="font-serif text-xl font-semibold text-ink">Manage Favorites</h2>
             <button type="button" @click="manageFavoritesModal=false" class="text-slate-400 hover:text-slate-600"><i class="ti ti-x text-xl"></i></button>
         </div>
         <div class="p-6 overflow-y-auto bg-slate-50 flex-1">
             <div class="mb-6 relative">
                 <input type="text" class="w-full" placeholder="Search product to add..." x-model="favSearch">
                 <div x-show="favSearch && favSearchResults.length > 0" class="absolute z-10 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-lg overflow-hidden max-h-60 overflow-y-auto">
                     <template x-for="res in favSearchResults" :key="res.product_id">
                         <button type="button" class="w-full text-left px-4 py-2 hover:bg-slate-50 flex justify-between items-center" @click="addToFavorites(res)">
                             <div>
                                 <div class="font-semibold text-sm" x-text="res.name"></div>
                                 <div class="text-xs text-slate-500" x-text="res.sku"></div>
                             </div>
                             <i class="ti ti-plus text-teal"></i>
                         </button>
                     </template>
                 </div>
             </div>
             
             <div class="space-y-2">
                <template x-for="(fav, idx) in favoriteList" :key="fav.product_id">
                    <div class="flex items-center justify-between bg-white border border-slate-200 rounded-lg p-3 shadow-sm transition-all"
                         :draggable="favSearch === ''"
                         @dragstart="dragStart($event, idx)"
                         @dragover="dragOver($event)"
                         @drop="dragDrop($event, idx)"
                         @dragend="dragEnd($event)"
                         :class="{'opacity-50 border-teal scale-[0.98]': draggedIdx === idx}">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0 pr-4">
                            <div class="cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-500 p-1" title="Drag to reorder">
                                <i class="ti ti-grip-vertical"></i>
                            </div>
                            
                            <div class="flex flex-col items-center justify-center shrink-0" title="Edit order number">
                                <input type="number" class="w-12 h-8 px-1 text-center border border-slate-200 rounded text-sm font-semibold text-slate-700 bg-slate-50 focus:bg-white focus:border-teal outline-none transition-colors" 
                                       min="1" :max="favoriteList.length" 
                                       :value="idx + 1" 
                                       @change="moveFav(idx, parseInt($event.target.value) - 1)">
                            </div>

                            <div class="min-w-0">
                                <div class="font-semibold text-sm truncate" x-text="fav.name"></div>
                                <div class="text-xs text-slate-500" x-text="fav.sku"></div>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" class="p-1 text-slate-400 hover:text-teal hover:bg-teal/10 rounded disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-slate-400" :disabled="idx === 0" @click="moveFavUp(idx)" title="Move Up"><i class="ti ti-arrow-up"></i></button>
                            <button type="button" class="p-1 text-slate-400 hover:text-teal hover:bg-teal/10 rounded disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-slate-400" :disabled="idx === favoriteList.length - 1" @click="moveFavDown(idx)" title="Move Down"><i class="ti ti-arrow-down"></i></button>
                            <div class="w-px h-5 bg-slate-200 mx-1"></div>
                            <button type="button" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded transition-colors" @click="removeFromFavorites(idx)" title="Remove from favorites"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </template>
                 <div x-show="favoriteList.length === 0" class="text-center py-8 text-slate-400 text-sm">
                     No favorite products. Search above to add some!
                 </div>
             </div>
         </div>
         <div class="border-t border-slate-100 px-6 py-4 bg-white flex justify-end gap-3">
             <button type="button" class="btn bg-white text-slate-600 border border-slate-200" @click="manageFavoritesModal=false">Cancel</button>
             <button type="button" class="btn-teal" @click="saveFavoritesOrder()" :disabled="savingFavorites">
                 <span x-show="savingFavorites" class="animate-spin inline-block mr-2"><i class="ti ti-loader"></i></span>
                 Save Order
             </button>
         </div>
     </div>
 </div>

 <div x-show="showHeldBillsModal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
     <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]" @click.outside="showHeldBillsModal=false">
         <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
             <h2 class="font-serif text-xl font-semibold text-ink">Held Bills</h2>
             <button type="button" @click="showHeldBillsModal=false" class="text-slate-400 hover:text-slate-600"><i class="ti ti-x text-xl"></i></button>
         </div>
         <div class="p-6 overflow-y-auto bg-slate-50 flex-1">
             <div class="space-y-3">
                <template x-for="(bill, idx) in heldBills" :key="bill.id">
                    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-800 text-lg">Rs. <span x-text="money(bill.total)"></span></div>
                            <div class="text-sm text-slate-500 mt-1 flex gap-3">
                                <span><i class="ti ti-clock"></i> <span x-text="bill.date"></span></span>
                                <span><i class="ti ti-box"></i> <span x-text="bill.itemsCount"></span> items</span>
                            </div>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" class="btn-teal text-xs py-1.5" @click="restoreHeldBill(idx)"><i class="ti ti-arrow-back-up mr-1"></i> Restore</button>
                            <button type="button" class="btn-soft text-xs py-1.5 text-red-500 border-red-200 bg-red-50 hover:bg-red-100" @click="deleteHeldBill(idx)"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </template>
                <div x-show="heldBills.length === 0" class="text-center py-12 text-slate-400">
                    <i class="ti ti-receipt text-4xl mb-2"></i>
                    <p>No held bills found.</p>
                </div>
             </div>
         </div>
     </div>
 </div>

 </div>
 </div>

@if(isset($saleSuccess) && $saleSuccess)
<div x-data="saleSuccessModal()" @keydown.escape.window="closeAll()" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/60 backdrop-blur-sm">
    <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl overflow-hidden" x-show="!smsModal">
        <div class="bg-emerald-500 p-6 text-center text-white relative">
            <button @click="closeAll()" class="absolute right-4 top-4 text-white/80 hover:text-white"><i class="ti ti-x text-2xl"></i></button>
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20 mb-4">
                <i class="ti ti-check text-4xl"></i>
            </div>
            <h2 class="text-3xl font-serif font-bold">Sale Completed!</h2>
            <p class="mt-2 text-emerald-100">{{ $saleSuccess->invoice_no }} · {{ $saleSuccess->customer?->name ?? 'Walk-in Customer' }}</p>
        </div>
        
        <div class="p-8">
            <div class="flex justify-between items-center bg-slate-50 p-4 rounded-xl border border-slate-100 mb-6">
                <div>
                    <div class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Total Amount</div>
                    <div class="text-2xl font-bold text-slate-800">Rs. {{ number_format($saleSuccess->grand_total, 2) }}</div>
                </div>
                @if($saleSuccess->due_total > 0)
                <div class="text-right">
                    <div class="text-sm font-semibold text-amber-600 uppercase tracking-wider">Due Amount</div>
                    <div class="text-2xl font-bold text-amber-700">Rs. {{ number_format($saleSuccess->due_total, 2) }}</div>
                </div>
                @endif
            </div>
            
            @php $smsEnabled = filter_var(\App\Models\BusinessSetting::read('sms_enabled', false), FILTER_VALIDATE_BOOL); @endphp
            <div class="grid {{ $smsEnabled ? 'grid-cols-2' : 'grid-cols-1' }} gap-4">
                <a href="{{ route('sales.pdf', $saleSuccess->id) }}" target="_blank" class="flex flex-col items-center justify-center p-4 bg-indigo-50 hover:bg-indigo-100 border border-indigo-100 rounded-xl text-indigo-700 transition font-bold gap-2">
                    <i class="ti ti-file-download text-3xl"></i> Download PDF Invoice
                </a>
                @if($smsEnabled)
                <button type="button" @click="openSmsModal()" class="flex flex-col items-center justify-center p-4 bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 rounded-xl text-emerald-700 transition font-bold gap-2">
                    <i class="ti ti-message-circle text-3xl"></i> Send SMS Receipt
                </button>
                @endif
            </div>
            
            <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                <button @click="closeAll()" class="btn-indigo px-8 py-3 w-full">Start New Sale</button>
            </div>
        </div>
    </div>
    
    <!-- SMS Modal (Nested state) -->
    <div x-show="smsModal" @click.away="smsModal = false" class="w-full max-w-md rounded-2xl bg-white shadow-xl overflow-hidden p-6 relative">
        <div x-show="smsSending" class="absolute inset-0 bg-white/80 backdrop-blur-sm z-10 flex flex-col items-center justify-center">
            <div class="text-indigo-600 mb-2">
                <i class="ti ti-loader animate-spin text-4xl"></i>
            </div>
            <div class="font-semibold text-slate-700">Sending SMS...</div>
        </div>
        
        <div x-show="smsSuccess" class="absolute inset-0 bg-white z-10 flex flex-col items-center justify-center text-center p-6">
            <div class="h-16 w-16 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mb-4">
                <i class="ti ti-check text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-800 mb-2">SMS Sent Successfully!</h3>
            <p class="text-slate-500 text-sm mb-6">The receipt link has been sent to the customer.</p>
            <button type="button" @click="closeAll()" class="px-6 py-2.5 font-bold text-white bg-slate-800 rounded-xl hover:bg-slate-900 w-full">Done</button>
        </div>
        
        <div class="flex justify-between items-center mb-5">
            <button @click="smsModal = false" class="text-slate-400 hover:text-slate-600 flex items-center gap-1 text-sm font-semibold"><i class="ti ti-arrow-left text-lg"></i> Back</button>
            <h3 class="text-xl font-bold text-slate-800">Send SMS</h3>
        </div>
        
        <div x-show="!customerId" class="mb-4 text-center">
            <div class="bg-amber-50 text-amber-800 p-4 rounded-xl border border-amber-200 mb-4 text-sm text-left">
                <i class="ti ti-alert-triangle mr-1"></i> This is a walk-in sale. Attach a customer to send SMS.
            </div>
            <div class="text-left mb-4">
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Select Existing Customer</label>
                <select class="w-full rounded-xl border-slate-200 py-2.5 px-3 bg-slate-50" x-model="selectedCustomer" @change="onSelectExistingCustomer($event)">
                    <option value="">-- Choose Customer --</option>
                    @foreach(\App\Models\Customer::orderBy('name')->get() as $c)
                        <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-phone="{{ $c->mobile ?? '' }}">{{ $c->name }} {{ $c->mobile ? '('.$c->mobile.')' : '(No phone)' }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="selectedCustomer" class="text-left space-y-3 mb-4 bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Customer Name (Editable)</label>
                    <input type="text" x-model="selectedCustomerName" class="w-full rounded-lg border-slate-200 py-2 px-3 bg-white" placeholder="Customer Name">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile Number (Editable)</label>
                    <input type="text" x-model="selectedCustomerPhone" class="w-full rounded-lg border-slate-200 py-2 px-3 bg-white font-mono" placeholder="07XXXXXXXX">
                </div>
            </div>
            <div x-show="!selectedCustomer">
                <div class="relative flex items-center py-2 mb-4">
                    <div class="flex-grow border-t border-slate-200"></div>
                    <span class="flex-shrink-0 mx-4 text-slate-400 text-xs font-semibold uppercase">OR QUICK ADD</span>
                    <div class="flex-grow border-t border-slate-200"></div>
                </div>
                <div class="text-left space-y-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">New Customer Name</label>
                        <input type="text" x-model="newCustomerName" class="w-full rounded-xl border-slate-200 py-2 px-3" placeholder="John Doe">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Mobile Number</label>
                        <input type="text" x-model="newCustomerPhone" class="w-full rounded-xl border-slate-200 py-2 px-3" placeholder="07XXXXXXXX">
                    </div>
                </div>
            </div>
        </div>
        
        <div x-show="customerId" class="mb-6">
            <p class="text-slate-600 mb-2">Send receipt via SMS to:</p>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Customer Name</label>
                    <input type="text" x-model="customerName" class="w-full rounded-lg border-slate-200 py-2 px-3 bg-white font-bold text-slate-800" placeholder="Customer Name">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-500 mb-1">Mobile Number</label>
                    <input type="text" x-model="customerPhone" class="w-full rounded-lg border-slate-200 py-2.5 px-3 bg-white font-mono text-lg font-bold" placeholder="07XXXXXXXX">
                </div>
            </div>
        </div>
        
        <div class="flex gap-3 justify-end pt-2 mt-4 border-t border-slate-100">
            <button type="button" @click="smsModal = false" class="px-5 py-2.5 font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Cancel</button>
            <button type="button" @click="processSms()" class="px-6 py-2.5 font-bold text-white bg-emerald-500 rounded-xl shadow-sm hover:bg-emerald-600 transition flex items-center gap-2" :disabled="!canSendSms()">
                <i class="ti ti-send"></i> Send SMS
            </button>
        </div>
    </div>
</div>
<script>
function saleSuccessModal() {
    return {
        saleId: {{ $saleSuccess->id }},
        customerId: {{ $saleSuccess->customer_id ?? 'null' }},
        customerName: @json($saleSuccess->customer?->name ?? ''),
        customerPhone: @json($saleSuccess->customer?->mobile ?? ''),
        originalCustomerName: @json($saleSuccess->customer?->name ?? ''),
        originalCustomerPhone: @json($saleSuccess->customer?->mobile ?? ''),
        smsModal: false,
        smsSending: false,
        smsSuccess: false,
        
        selectedCustomer: '',
        selectedCustomerName: '',
        selectedCustomerPhone: '',
        newCustomerName: '',
        newCustomerPhone: '',
        
        openSmsModal() {
            this.smsModal = true;
            this.smsSuccess = false;
        },
        
        onSelectExistingCustomer(e) {
            const opt = e.target.selectedOptions[0];
            if (this.selectedCustomer && opt) {
                this.selectedCustomerName = opt.dataset.name || '';
                this.selectedCustomerPhone = opt.dataset.phone || '';
            } else {
                this.selectedCustomerName = '';
                this.selectedCustomerPhone = '';
            }
        },
        
        closeAll() {
            window.location.href = "{{ route('pos.' . $type) }}";
        },
        
        canSendSms() {
            if (this.customerId) {
                return this.customerName.trim().length > 0 && this.customerPhone.trim().length > 0;
            }
            if (this.selectedCustomer) {
                return this.selectedCustomerName.trim().length > 0 && this.selectedCustomerPhone.trim().length > 0;
            }
            return this.newCustomerName.trim().length > 0 && this.newCustomerPhone.trim().length > 0;
        },
        
        async processSms() {
            if (!this.canSendSms()) return;
            this.smsSending = true;
            try {
                let payload = null;
                if (!this.customerId) {
                    if (this.selectedCustomer) {
                        payload = {
                            attach_customer_id: this.selectedCustomer,
                            update_name: this.selectedCustomerName.trim(),
                            update_phone: this.selectedCustomerPhone.trim()
                        };
                    } else {
                        payload = {
                            new_customer_name: this.newCustomerName.trim(),
                            new_customer_phone: this.newCustomerPhone.trim()
                        };
                    }
                } else if (this.customerName.trim() !== this.originalCustomerName.trim() || this.customerPhone.trim() !== this.originalCustomerPhone.trim()) {
                    payload = {
                        update_name: this.customerName.trim(),
                        update_phone: this.customerPhone.trim()
                    };
                }

                if (payload) {
                    let updateRes = await fetch(`/sales/${this.saleId}/update-customer`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify(payload)
                    });
                    if (!updateRes.ok) throw new Error('Failed to update customer');
                    let updateData = await updateRes.json();
                    if (updateData.customer) {
                        this.customerId = updateData.customer.id;
                        this.customerName = updateData.customer.name || '';
                        this.customerPhone = updateData.customer.mobile || '';
                        this.originalCustomerName = this.customerName;
                        this.originalCustomerPhone = this.customerPhone;
                    }
                }
                
                let smsRes = await fetch(`/sales/${this.saleId}/sms`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                });
                if (!smsRes.ok) throw new Error('Failed to send SMS');
                
                this.smsSending = false;
                this.smsSuccess = true;
            } catch (e) {
                this.smsSending = false;
                alert('An error occurred: ' + e.message);
            }
        }
    }
}
</script>
@endif


@push('scripts')<script>function pos(catalog,type,methods){let editSale='{{ session('edit_sale_id', '') }}';let savedState={};if(!editSale){try{savedState=JSON.parse(localStorage.getItem('pos_active_state_'+type))||{};}catch(e){}}return{catalog,type,methods,search:'',category:'',cart:editSale?@json(session('edit_cart', [])):(savedState.cart||[]),customer:editSale?'{{ session('edit_customer', '') }}':(savedState.customer||''),editSaleId:editSale,editInvoiceNo:'{{ session('edit_invoice_no', '') }}',token:'{{ \Illuminate\Support\Str::uuid() }}',submitting:false,showPaymentModal:false,paymentRows:[],sellNote:editSale?'':(savedState.sellNote||''),staffNote:editSale?'':(savedState.staffNote||''),paymentError:'',editModal:false,editingLineIndex:null,
addCustomerModal:false,addCustomerError:'',savingCustomer:false,newCust:{name:'',mobile:'',email:'',opening_balance:''},manageFavoritesModal:false,favSearch:'',favoriteList:[],savingFavorites:false,globalDiscountType:editSale?'fixed':(savedState.globalDiscountType||'fixed'),globalDiscountValue:editSale?0:(savedState.globalDiscountValue||0),draggedIdx:null,
showHeldBillsModal:false,heldBills:JSON.parse(localStorage.getItem('pos_held_bills_'+type)||'[]'),
init(){this.$watch('cart',()=>this.saveActiveState());this.$watch('customer',()=>this.saveActiveState());this.$watch('globalDiscountType',()=>this.saveActiveState());this.$watch('globalDiscountValue',()=>this.saveActiveState());this.$watch('sellNote',()=>this.saveActiveState());this.$watch('staffNote',()=>this.saveActiveState());},
saveActiveState(){if(!this.editSaleId){localStorage.setItem('pos_active_state_'+this.type,JSON.stringify({cart:this.cart,customer:this.customer,globalDiscountType:this.globalDiscountType,globalDiscountValue:this.globalDiscountValue,sellNote:this.sellNote,staffNote:this.staffNote}));}},
openEditModal(i){this.editingLineIndex=i;this.editModal=true;},closeEditModal(){this.editModal=false;this.editingLineIndex=null;},showError(msg){this.paymentError=msg;setTimeout(()=>this.paymentError='',4000);},
saveNewCustomer(){
    if(!this.newCust.name) { this.addCustomerError = 'Name is required'; return; }
    this.addCustomerError = '';
    this.savingCustomer = true;
    
    fetch('{{ route("customers.store") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify(this.newCust)
    }).then(async res => {
        let data = await res.json();
        this.savingCustomer = false;
        if(res.ok) {
            this.addCustomerModal = false;
            this.newCust = {name:'', mobile:'', email:'', opening_balance:''};
            let sel = document.querySelector('select[name="customer_id"]');
            let opt = new Option(`${data.name} ${data.mobile ? '· '+data.mobile : ''}`, data.id);
            sel.add(opt, 1);
            this.customer = data.id;
        } else {
            if (data.errors) {
                this.addCustomerError = Object.values(data.errors).flat().join(' ');
            } else {
                this.addCustomerError = data.message || 'Error saving customer';
            }
        }
    }).catch(e => {
        this.savingCustomer = false;
        this.addCustomerError = 'Connection error';
    });
},
clearCart(){
    this.cart=[];
    this.customer='';
    this.sellNote='';
    this.staffNote='';
    this.globalDiscountType='fixed';
    this.globalDiscountValue=0;
},
holdCart(){
    if(this.cart.length===0)return;
    let bill={
        id:Date.now(),
        date:new Date().toLocaleString(),
        cart:JSON.parse(JSON.stringify(this.cart)),
        customer:this.customer,
        sellNote:this.sellNote,
        staffNote:this.staffNote,
        total:this.total,
        itemsCount:this.cart.length
    };
    this.heldBills.push(bill);
    this.saveHeldBills();
    this.clearCart();
},
saveHeldBills(){
    localStorage.setItem('pos_held_bills_'+this.type,JSON.stringify(this.heldBills));
},
restoreHeldBill(index){
    let bill=this.heldBills[index];
    this.cart=JSON.parse(JSON.stringify(bill.cart));
    this.customer=bill.customer;
    this.sellNote=bill.sellNote;
    this.staffNote=bill.staffNote;
    this.deleteHeldBill(index);
    this.showHeldBillsModal=false;
},
deleteHeldBill(index){
    this.heldBills.splice(index,1);
    this.saveHeldBills();
},
get filtered(){let s=this.search.toLowerCase();return this.catalog.filter(x=>(!this.category||String(x.category_id)===this.category)&&(!s||`${x.name} ${x.sku} ${x.barcode||''} ${x.remnant_no||''} ${x.colour||''}`.toLowerCase().includes(s))).sort((a,b)=>{if(b.is_favorite!==a.is_favorite)return (b.is_favorite?1:0)-(a.is_favorite?1:0);return (a.favorite_order||0)-(b.favorite_order||0)})},addUniqueSearch(){let matches=this.filtered;if(matches.length!==1)return;this.add(matches[0]);this.search='';},autoAddUnique(){if(!this.search.trim())return;this.addUniqueSearch();},available(item,u){return u?Number(item.stock/u.rate).toFixed(3):0},unitPrice(item){return item.units[0]?item.units[0].price:0},unitSymbol(item){return item.units[0]?item.units[0].symbol:''},availabilityLabel(item){let unit=item.units[0];if(!unit)return '';return this.type==='remnant'?item.display_qty+' '+unit.symbol:this.available(item,unit)+' '+unit.symbol},itemFieldName(index,field){return `items[${index}][${field}]`},methodIsCheque(id){let method=this.methods.find(item=>item.id==id);return Boolean(method&&method.code.includes('cheque'))},addPaymentRow(){this.paymentRows.push({amount:0,method_id:'',note:'',cheque_number:'',bank:'',cheque_date:''})},removePaymentRow(index){this.paymentRows.splice(index,1)},removeCartLine(index){this.cart.splice(index,1)},add(item){let u=item.units[0];if(!u)return;let key=item.key+'-'+u.unit_id+'-'+Date.now()+'-'+Math.random().toString(36).substr(2,5);this.cart.unshift({...item,lineKey:key,unit_id:u.unit_id,quantity:1,price:u.price,discount_type:'fixed',discount_value:0,maxDisplay:Number(item.stock/u.rate).toFixed(3)})},unitChanged(line){let u=line.units.find(x=>x.unit_id==line.unit_id);if(!u)return;line.price=u.price;line.maxDisplay=Number(line.stock/u.rate).toFixed(3);line.lineKey=line.key+'-'+u.unit_id+'-'+Date.now()},lineDiscountAmount(l){let q=Number(l.quantity)||0;let p=Number(l.price)||0;let v=Number(l.discount_value)||0;if(l.discount_type==='percentage'){return (q*p)*(v/100);}return v;},lineTotal(l){return Math.max(0,(Number(l.quantity)||0)*(Number(l.price)||0)-this.lineDiscountAmount(l))},get subtotal(){return this.cart.reduce((s,l)=>s+(Number(l.quantity)||0)*(Number(l.price)||0),0)},get discount(){let ld=this.cart.reduce((s,l)=>s+this.lineDiscountAmount(l),0);let sub=this.subtotal-ld;let v=Number(this.globalDiscountValue)||0;let g=this.globalDiscountType==='percentage'?(sub*v/100):v;return ld+g;},get total(){return Math.max(0,this.subtotal-this.discount)},get totalPaying(){return this.paymentRows.reduce((s,r)=>s+(Number(r.amount)||0),0)},get changeReturn(){return Math.max(0,this.totalPaying-this.total)},get balance(){return Math.max(0,this.total-this.totalPaying)},money(v){return Number(v||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})},openPaymentModal(){if(this.cart.length===0)return;if(this.paymentRows.length===0){this.paymentRows=[{amount:this.total,method_id:{{ $methods->firstWhere('code','cash')?->id ?? '""' }},note:'',cheque_number:'',bank:'',cheque_date:''}];}this.showPaymentModal=true;},duePay(){if(this.cart.length===0)return;if(!this.customer){this.showError("Please select the customer to complete this");return;}this.paymentRows=[];this.submitSale();},quickPay(){if(this.cart.length===0)return;this.paymentRows=[{amount:this.total,method_id:{{ $methods->firstWhere('code','cash')?->id ?? '""' }},note:'',cheque_number:'',bank:'',cheque_date:''}];this.submitSale();},handleKey(e){if(this.showPaymentModal||this.editModal||this.showHeldBillsModal)return;if(e.key==='F4'){e.preventDefault();this.openPaymentModal();}if(e.key==='F10'){e.preventDefault();this.quickPay();}if(e.key==='F6'){e.preventDefault();this.holdCart();}},openManageFavorites(){this.favoriteList=this.catalog.filter(x=>x.is_favorite).sort((a,b)=>a.favorite_order-b.favorite_order);this.favSearch='';this.manageFavoritesModal=true;},get favSearchResults(){if(!this.favSearch.trim())return[];let s=this.favSearch.toLowerCase();let addedIds=this.favoriteList.map(f=>f.product_id);return this.catalog.filter(x=>!addedIds.includes(x.product_id)&&(!s||`${x.name} ${x.sku}`.toLowerCase().includes(s)));},addToFavorites(item){this.favoriteList.push({...item});this.favSearch='';},removeFromFavorites(idx){this.favoriteList.splice(idx,1);},moveFavUp(idx){if(idx>0){let temp=this.favoriteList[idx];this.favoriteList[idx]=this.favoriteList[idx-1];this.favoriteList[idx-1]=temp;}},moveFavDown(idx){if(idx<this.favoriteList.length-1){let temp=this.favoriteList[idx];this.favoriteList[idx]=this.favoriteList[idx+1];this.favoriteList[idx+1]=temp;}},dragStart(event,idx){this.draggedIdx=idx;event.dataTransfer.effectAllowed='move';},dragOver(event){event.preventDefault();event.dataTransfer.dropEffect='move';},dragDrop(event,idx){event.preventDefault();if(this.draggedIdx!==null){this.moveFav(this.draggedIdx,idx);this.draggedIdx=null;}},dragEnd(event){this.draggedIdx=null;},moveFav(from,to){if(from===to||to<0||to>=this.favoriteList.length){this.favoriteList=[...this.favoriteList];return;}let item=this.favoriteList.splice(from,1)[0];this.favoriteList.splice(to,0,item);},saveFavoritesOrder(){this.savingFavorites=true;let ids=this.favoriteList.map(x=>x.product_id);fetch('{{ route("products.favorites.reorder") }}',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content'),'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({favorite_ids:ids})}).then(res=>res.json()).then(data=>{this.savingFavorites=false;if(data.success){this.catalog.forEach(item=>{let favIdx=ids.indexOf(item.product_id);if(favIdx!==-1){item.is_favorite=true;item.favorite_order=favIdx+1;}else{item.is_favorite=false;item.favorite_order=0;}});this.manageFavoritesModal=false;}}).catch(e=>{this.savingFavorites=false;alert('Error saving favorites');});},submitSale(){if(this.cart.length===0)return;if(this.paymentRows.length && this.paymentRows.some(r=>!r.method_id)){this.showError("Please select a payment method for all rows.");return;}let missingCheque=this.paymentRows.some(r=>{let m=this.methods.find(m=>m.id==r.method_id);return m?.code.includes('cheque')&&(!r.cheque_number||!r.bank||!r.cheque_date);});if(missingCheque){this.showError("Cheque payments require cheque number, bank, and date.");return;}let missingRef=this.paymentRows.some(r=>{let m=this.methods.find(m=>m.id==r.method_id);return m?.requires_reference&&!r.note&&!m?.code.includes('cheque');});if(missingRef){this.showError("A payment reference (note) is required for the selected method.");return;}let hasCheque=this.paymentRows.some(r=>this.methods.find(m=>m.id==r.method_id)?.code.includes('cheque'));let hasDue=this.totalPaying<this.total;if((hasCheque||hasDue)&&!this.customer){this.showError("Please select the customer to complete this");return;}this.submitting=true;let form=document.getElementById('checkout-form');
let formData = new FormData(form);
let ld=this.cart.reduce((s,l)=>s+this.lineDiscountAmount(l),0);let sub=this.subtotal-ld;let v=Number(this.globalDiscountValue)||0;let g=this.globalDiscountType==='percentage'?(sub*v/100):v;
this.cart.forEach((c,i)=>{
    let ls=(Number(c.quantity)||0)*(Number(c.price)||0)-this.lineDiscountAmount(c);
    let pg=sub>0?(ls/sub)*g:0;
    let td=this.lineDiscountAmount(c)+pg;
    formData.append(`items[${i}][product_id]`, c.product_id);
    if(c.remnant_id) formData.append(`items[${i}][remnant_id]`, c.remnant_id);
    formData.append(`items[${i}][unit_id]`, c.unit_id);
    formData.append(`items[${i}][quantity]`, c.quantity||0);
    formData.append(`items[${i}][unit_price]`, c.price||0);
    formData.append(`items[${i}][discount_amount]`, td.toFixed(4));
});
this.paymentRows.forEach((r,i)=>{
    formData.append(`payments[${i}][payment_method_id]`, r.method_id);
    formData.append(`payments[${i}][amount]`, r.amount||0);
    if(r.note) formData.append(`payments[${i}][reference]`, r.note);
    if(this.methods.find(m=>m.id==r.method_id)?.code.includes('cheque')){
        formData.append(`payments[${i}][cheque_number]`, r.cheque_number||'');
        formData.append(`payments[${i}][bank]`, r.bank||'');
        formData.append(`payments[${i}][cheque_date]`, r.cheque_date||'');
    }
});

fetch(form.action, {
    method: 'POST',
    body: formData,
    headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }
})
.then(res => res.json().then(data => ({ status: res.status, ok: res.ok, data })))
.then(res => {
    if (res.ok) {
        localStorage.removeItem('pos_active_state_' + this.type);
        window.location.href = res.data.redirect;
    } else {
        this.submitting = false;
        let msg = res.data.message || 'An error occurred';
        if (res.status === 422 && res.data.errors) {
            msg = Object.values(res.data.errors).flat().join('\n');
        }
        if (this.showPaymentModal) {
            this.showError(msg);
        } else {
            alert(msg);
        }
    }
})
.catch(e => {
    this.submitting = false;
    if (this.showPaymentModal) {
        this.showError('Network error occurred.');
    } else {
        alert('Network error occurred.');
    }
});

}}}</script>@endpush @endsection
