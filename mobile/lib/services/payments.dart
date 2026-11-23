import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../data/repository.dart';

class PaymentOutcome {
  PaymentOutcome.paid(this.paymentId, this.signature) : cancelled = false;
  PaymentOutcome.cancelled()
      : paymentId = null,
        signature = null,
        cancelled = true;

  final String? paymentId;
  final String? signature;
  final bool cancelled;
}

/// Opens the Razorpay native checkout for a server-created order.
Future<PaymentOutcome> openRazorpay(
  BuildContext context, {
  required String key,
  required String gatewayOrderId,
  required int amountPaise,
  required String orderCode,
  required String customerName,
  required String customerPhone,
}) {
  final completer = Completer<PaymentOutcome>();
  final razorpay = Razorpay();

  void finish(PaymentOutcome outcome) {
    razorpay.clear();
    if (!completer.isCompleted) completer.complete(outcome);
  }

  razorpay.on(Razorpay.EVENT_PAYMENT_SUCCESS, (PaymentSuccessResponse response) {
    finish(PaymentOutcome.paid(response.paymentId, response.signature));
  });
  razorpay.on(Razorpay.EVENT_PAYMENT_ERROR, (PaymentFailureResponse response) {
    finish(PaymentOutcome.cancelled());
  });
  razorpay.on(Razorpay.EVENT_EXTERNAL_WALLET, (ExternalWalletResponse response) {
    finish(PaymentOutcome.cancelled());
  });

  razorpay.open({
    'key': key,
    'amount': amountPaise,
    'order_id': gatewayOrderId,
    'name': 'DeviceCare',
    'description': 'Order $orderCode',
    'prefill': {'contact': customerPhone, 'name': customerName},
    'theme': {'color': '#0F766E'},
  });

  return completer.future;
}

/// Opens the Cashfree hosted checkout (JS SDK v3) inside a WebView and resolves
/// with the Cashfree payment id once checkout reports success.
Future<PaymentOutcome> openCashfree(
  BuildContext context, {
  required String paymentSessionId,
  required bool production,
}) {
  return Navigator.of(context).push<PaymentOutcome>(
    MaterialPageRoute(
      builder: (context) => CashfreeCheckoutPage(
        paymentSessionId: paymentSessionId,
        production: production,
      ),
    ),
  ).then((outcome) => outcome ?? PaymentOutcome.cancelled());
}

class CashfreeCheckoutPage extends StatefulWidget {
  const CashfreeCheckoutPage({super.key, required this.paymentSessionId, required this.production});

  final String paymentSessionId;
  final bool production;

  @override
  State<CashfreeCheckoutPage> createState() => _CashfreeCheckoutPageState();
}

class _CashfreeCheckoutPageState extends State<CashfreeCheckoutPage> {
  late final WebViewController _controller;
  bool _finished = false;

  @override
  void initState() {
    super.initState();

    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..addJavaScriptChannel('CashfreeBridge', onMessageReceived: (message) {
        final payload = message.message;
        if (payload == 'cancel') {
          _complete(PaymentOutcome.cancelled());
          return;
        }

        try {
          final data = jsonDecode(payload) as Map<String, dynamic>;
          final id = data['paymentId']?.toString();
          if (id != null && id.isNotEmpty) {
            _complete(PaymentOutcome.paid(id, data['signature']?.toString()));
          }
        } catch (_) {
          _complete(PaymentOutcome.cancelled());
        }
      })
      ..loadHtmlString(_html(), baseUrl: 'https://sdk.cashfree.com');
  }

  String _html() {
    final mode = widget.production ? 'production' : 'sandbox';
    return '''
<!doctype html>
<html>
<head><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;font-family:sans-serif">
<div id="loading" style="padding:24px">Opening secure payment…</div>
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script>
  const cashfree = Cashfree({ mode: "$mode" });
  cashfree.checkout({
    paymentSessionId: "${widget.paymentSessionId}",
    redirectTarget: "_self"
  }).then(function (result) {
    if (result.error) {
      CashfreeBridge.postMessage("cancel");
      return;
    }
    const details = result.paymentDetails || {};
    CashfreeBridge.postMessage(JSON.stringify({
      paymentId: details.paymentId || "",
      signature: details.signature || ""
    }));
  }).catch(function () {
    CashfreeBridge.postMessage("cancel");
  });
</script>
</body>
</html>
''';
  }

  void _complete(PaymentOutcome outcome) {
    if (_finished) return;
    _finished = true;
    if (mounted) Navigator.of(context).pop(outcome);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Secure payment')),
      body: WebViewWidget(controller: _controller),
    );
  }
}

/// Verifies a gateway callback on the server before showing success.
Future<Map<String, dynamic>> verifyWithServer(
  Repository repository,
  String orderCode,
  String gateway,
  PaymentOutcome outcome,
) {
  return repository.verifyPayment(orderCode, gateway, outcome.paymentId ?? '', signature: outcome.signature);
}

class PaymentException implements Exception {
  PaymentException(this.message);
  final String message;

  @override
  String toString() => message;
}

/// Small helper used by checkout and repair/AMC payment screens.
Future<Map<String, dynamic>> payOrder({
  required Repository repository,
  required BuildContext context,
  required String orderCode,
  required String gateway,
  required bool production,
  required int amountPaise,
  required String customerName,
  required String customerPhone,
  String? razorpayKey,
  String? razorpayOrderId,
  String? paymentSessionId,
}) async {
  if (gateway == 'cod') {
    return {'status': 'cod'};
  }

  if (gateway == 'razorpay') {
    if (razorpayKey == null || razorpayOrderId == null) {
      throw PaymentException('Razorpay is not configured on the server.');
    }

    final outcome = await openRazorpay(
      context,
      key: razorpayKey,
      gatewayOrderId: razorpayOrderId,
      amountPaise: amountPaise,
      orderCode: orderCode,
      customerName: customerName,
      customerPhone: customerPhone,
    );

    if (outcome.cancelled) throw PaymentException('Payment cancelled.');

    return verifyWithServer(repository, orderCode, 'razorpay', outcome);
  }

  if (paymentSessionId == null) {
    throw PaymentException('Cashfree is not configured on the server.');
  }

  final outcome = await openCashfree(context, paymentSessionId: paymentSessionId, production: production);
  if (outcome.cancelled) throw PaymentException('Payment cancelled.');

  return verifyWithServer(repository, orderCode, 'cashfree', outcome);
}
