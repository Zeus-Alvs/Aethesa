<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Confirmação do Pedido #{{ $order->id }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #18181b; line-height: 1.5; max-width: 600px; margin: 0 auto; padding: 24px;">
    <h1 style="font-size: 20px; margin-bottom: 8px;">Pedido #{{ $order->id }} confirmado</h1>
    <p>Olá, <strong>{{ $order->user?->name }}</strong>. Seu pedido na <strong>Aethesa</strong> foi registrado com sucesso e o estoque já foi reservado.</p>

    <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
        <thead>
            <tr style="border-bottom: 1px solid #d4d4d8; text-align: left;">
                <th style="padding: 8px 0;">Produto</th>
                <th style="padding: 8px 0;">Qtd</th>
                <th style="padding: 8px 0; text-align: right;">Unitário</th>
                <th style="padding: 8px 0; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr style="border-bottom: 1px solid #f4f4f5;">
                    <td style="padding: 8px 0;">{{ $item->product_name }}</td>
                    <td style="padding: 8px 0;">{{ $item->quantity }}</td>
                    <td style="padding: 8px 0; text-align: right;">R$ {{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                    <td style="padding: 8px 0; text-align: right;">R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-size: 16px; text-align: right;">
        <strong>Total: R$ {{ number_format((float) $order->total_amount, 2, ',', '.') }}</strong>
    </p>
</body>
</html>
