<table border="1" style="border-collapse:collapse; font-family:Calibri, Arial, sans-serif; font-size:12px;">
    <tr>
        <td colspan="12"
            style="
                font-weight:bold;
                font-size:18px;
                text-align:center;
                border:1px solid black;
                background-color:#2f5597;
                color:#ffffff;
                padding:8px 0;
            ">
            PRODUCT LIST
        </td>
    </tr>

    <tr>
        <td colspan="12" style="border:1px solid black; text-align:right; padding:4px 8px; background-color:#f2f2f2; font-style:italic;">
            Generated on: {{ now()->format('d-M-Y h:i A') }}
        </td>
    </tr>

    <thead>
        <tr>
            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                S.No
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Product Code
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Product Name
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Product Type
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Category
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Unit Name
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Conversion
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Base Unit
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Active
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Sellable
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Rate
            </th>

            <th style="
                font-weight: bold;
                background-color: #d9d9d9;
                text-align: center;
                border: 1px solid black;
            ">
                Minimum Rate
            </th>
        </tr>
    </thead>

    <tbody>

        @foreach($products as $product)

        <tr style="background-color: {{ $loop->even ? '#f7f9fc' : '#ffffff' }};">

            <td style="border:1px solid black; text-align:center;">
                {{ $loop->iteration }}
            </td>

            <td style="border:1px solid black;">
                {{ $product->product_code }}
            </td>

            <td style="border:1px solid black;">
                {{ $product->product_name }}
            </td>

            <td style="border:1px solid black;">
                {{ $product->product_type }}
            </td>

            <td style="border:1px solid black;">
                {{ $product->category_id }} - {{ $product->category_name }}
            </td>

            <td style="border:1px solid black; text-align:center;">
                {{ $product->unit_name }}
            </td>

            <td style="border:1px solid black; text-align:center;">
                @if($product->base_unit == 'YES')
                    Base Unit
                @else
                    1 {{ $product->unit_name }} = {{ number_format($product->qty, 3) }} {{ $product->base_unit_name }}
                @endif
            </td>

            <td style="border:1px solid black; text-align:center;">
                {{ $product->base_unit }}
            </td>

            <td style="border:1px solid black; text-align:center;">
                {{ $product->active == 1 ? 'Yes' : 'No' }}
            </td>

            <td style="border:1px solid black; text-align:center;">
                {{ $product->is_sellable == 1 ? 'Yes' : 'No' }}
            </td>

            <td style="border:1px solid black; text-align:right;">
                {{ number_format($product->rate, 2) }}
            </td>

            <td style="border:1px solid black; text-align:right;">
                {{ number_format($product->minimum_rate, 2) }}
            </td>

        </tr>

        @endforeach

    </tbody>

</table>
