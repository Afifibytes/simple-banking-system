<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Make Deposit') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="max-w-md mx-auto">
                        <div class="text-center mb-8">
                            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">Deposit Money</h3>
                            <p class="mt-2 text-sm text-gray-500">
                                Add money to your account securely
                            </p>
                        </div>

                        <!-- Account Info -->
                        <div class="bg-gray-50 p-4 rounded-lg mb-6">
                            <h4 class="font-medium text-gray-900 mb-2">Account Information</h4>
                            <div class="text-sm text-gray-600">
                                <p><span class="font-medium">Account Number:</span> {{ $account->account_number }}</p>
                                <p><span class="font-medium">Current Balance:</span> ${{ number_format($account->balance, 2) }}</p>
                                <p><span class="font-medium">Status:</span> 
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        {{ ucfirst($account->status) }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('deposit.store') }}">
                            @csrf
                            
                            <!-- Amount -->
                            <div class="mb-4">
                                <x-input-label for="amount" :value="__('Amount')" />
                                <x-text-input id="amount" class="block mt-1 w-full" type="number" name="amount" 
                                            :value="old('amount')" required autofocus step="0.01" min="0.01" max="1000000"
                                            placeholder="0.00" />
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                                <p class="mt-1 text-sm text-gray-500">Minimum: $0.01, Maximum: $1,000,000.00</p>
                            </div>

                            <!-- Description -->
                            <div class="mb-6">
                                <x-input-label for="description" :value="__('Description (Optional)')" />
                                <x-text-input id="description" class="block mt-1 w-full" type="text" name="description" 
                                            :value="old('description')" maxlength="255"
                                            placeholder="e.g., Salary deposit, Gift money, etc." />
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                <p class="mt-1 text-sm text-gray-500">Optional description for your records</p>
                            </div>

                            <!-- Security Notice -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-blue-800">
                                            Secure Transaction
                                        </h3>
                                        <div class="mt-2 text-sm text-blue-700">
                                            <p>
                                                Your deposit will be processed immediately and securely. 
                                                You will receive a confirmation once the transaction is complete.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">
                                    ← Back to Dashboard
                                </a>
                                
                                <x-primary-button>
                                    {{ __('Make Deposit') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
