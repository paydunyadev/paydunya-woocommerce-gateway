(function () {
  const settings = window.wc.wcSettings.getSetting("paydunya_data", {});
  const { createElement } = window.wp.element;
  const { decodeEntities } = window.wp.htmlEntities;

  const label = decodeEntities(settings.title || "") || window.wp.i18n.__("PAYDUNYA", "paydunya");
  const description = decodeEntities(
    settings.description ||
      "PAYDUNYA est la plateforme qui facilite le paiement pour l'achat de biens et services via mobile money et cartes bancaires."
  );

  const Content = () =>
    createElement(
      "div",
      { style: { display: "flex", alignItems: "center" } },
      settings.icon
        ? createElement("img", {
            src: settings.icon,
            alt: label,
            style: { width: "32px", height: "32px", marginRight: "5px" },
          })
        : null,
      createElement("span", null, description)
    );

  window.wc.wcBlocksRegistry.registerPaymentMethod({
    name: "paydunya",
    label: label,
    content: createElement(Content, null),
    edit: createElement(Content, null),
    canMakePayment: () => true,
    ariaLabel: label,
    supports: {
      features: settings.supports || ["products"],
    },
  });
})();
