<?php

namespace App\Services\Financial;

use App\Models\FinancialCurrency;
use App\Models\FinancialExchangeRate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class CurrencyService
{
    protected $baseCurrency = 'USD';
    protected $cacheDuration = 3600; // 1 hour

    public function getExchangeRate($fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return 1;
        }

        $cacheKey = "exchange_rate_{$fromCurrency}_{$toCurrency}";
        
        return Cache::remember($cacheKey, $this->cacheDuration, function () use ($fromCurrency, $toCurrency) {
            $rate = FinancialExchangeRate::where('from_currency', $fromCurrency)
                ->where('to_currency', $toCurrency)
                ->where('date', Carbon::today())
                ->first();

            if (!$rate) {
                $rate = $this->fetchExchangeRate($fromCurrency, $toCurrency);
            }

            return $rate->rate;
        });
    }

    public function convertAmount($amount, $fromCurrency, $toCurrency)
    {
        $rate = $this->getExchangeRate($fromCurrency, $toCurrency);
        return $amount * $rate;
    }

    public function updateExchangeRates()
    {
        $currencies = FinancialCurrency::where('is_active', true)->get();
        $baseCurrency = $this->baseCurrency;

        foreach ($currencies as $currency) {
            if ($currency->code === $baseCurrency) {
                continue;
            }

            $rate = $this->fetchExchangeRate($baseCurrency, $currency->code);
            
            FinancialExchangeRate::updateOrCreate(
                [
                    'from_currency' => $baseCurrency,
                    'to_currency' => $currency->code,
                    'date' => Carbon::today(),
                ],
                [
                    'rate' => $rate->rate,
                    'source' => $rate->source,
                ]
            );

            // Create reverse rate
            FinancialExchangeRate::updateOrCreate(
                [
                    'from_currency' => $currency->code,
                    'to_currency' => $baseCurrency,
                    'date' => Carbon::today(),
                ],
                [
                    'rate' => 1 / $rate->rate,
                    'source' => $rate->source,
                ]
            );
        }

        return true;
    }

    public function getSupportedCurrencies()
    {
        return Cache::remember('supported_currencies', $this->cacheDuration, function () {
            return FinancialCurrency::where('is_active', true)
                ->orderBy('code')
                ->get();
        });
    }

    public function addCurrency(array $data)
    {
        $currency = FinancialCurrency::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'symbol' => $data['symbol'],
            'decimal_places' => $data['decimal_places'] ?? 2,
            'is_active' => $data['is_active'] ?? true,
        ]);

        Cache::forget('supported_currencies');

        return $currency;
    }

    public function updateCurrency(FinancialCurrency $currency, array $data)
    {
        $currency->update([
            'name' => $data['name'] ?? $currency->name,
            'symbol' => $data['symbol'] ?? $currency->symbol,
            'decimal_places' => $data['decimal_places'] ?? $currency->decimal_places,
            'is_active' => $data['is_active'] ?? $currency->is_active,
        ]);

        Cache::forget('supported_currencies');

        return $currency;
    }

    public function formatAmount($amount, $currency)
    {
        $currency = FinancialCurrency::where('code', $currency)->first();
        
        if (!$currency) {
            throw new \Exception('Invalid currency code.');
        }

        $formattedAmount = number_format(
            $amount,
            $currency->decimal_places,
            '.',
            ','
        );

        return $currency->symbol . ' ' . $formattedAmount;
    }

    protected function fetchExchangeRate($fromCurrency, $toCurrency)
    {
        // You can implement your preferred exchange rate API here
        // This is a placeholder implementation
        $response = Http::get('https://api.exchangerate-api.com/v4/latest/' . $fromCurrency);
        
        if (!$response->successful()) {
            throw new \Exception('Failed to fetch exchange rate.');
        }

        $data = $response->json();
        
        if (!isset($data['rates'][$toCurrency])) {
            throw new \Exception('Exchange rate not available for the specified currency pair.');
        }

        return (object) [
            'rate' => $data['rates'][$toCurrency],
            'source' => 'exchangerate-api.com',
        ];
    }

    public function getHistoricalRates($fromCurrency, $toCurrency, $startDate, $endDate)
    {
        return FinancialExchangeRate::where('from_currency', $fromCurrency)
            ->where('to_currency', $toCurrency)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();
    }

    public function getCurrencyStats($currency)
    {
        $rates = FinancialExchangeRate::where('to_currency', $currency)
            ->where('date', '>=', Carbon::now()->subDays(30))
            ->orderBy('date')
            ->get();

        if ($rates->isEmpty()) {
            return null;
        }

        $currentRate = $rates->last()->rate;
        $previousRate = $rates->first()->rate;
        $change = $currentRate - $previousRate;
        $changePercentage = ($change / $previousRate) * 100;

        return [
            'current_rate' => $currentRate,
            'change' => $change,
            'change_percentage' => $changePercentage,
            'highest_rate' => $rates->max('rate'),
            'lowest_rate' => $rates->min('rate'),
            'average_rate' => $rates->avg('rate'),
        ];
    }
} 