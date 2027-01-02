import {
  RangeControl,
  PanelBody,
  PanelRow,
  TextControl,
  __experimentalUnitControl as UnitControl,
  Button,
  Dashicon,
  SelectControl,
  ToggleControl,
  
} from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import {
  Label,
  Background,
  InlineMediaUpload,

} from "../../../../../../../../bpl-tools/Components";
import { useState } from "react";
import { BDevice } from "../../../../../../../../bpl-tools/Components/Deprecated";
import { gearIcon } from "../../../../../../../../bpl-tools/utils/icons";
import ProCard from "../ProCard";


// Printed by includes/class-infocards-plugin.php (correct for WordPress in a subfolder too).
const pricingUrl = window.infoCardsEditor?.pricingUrl || "https://bplugins.com/products/info-cards/pricing/";

const General = ({
  attributes,
  setAttributes,
  updateCard,

}) => {
  const {
    cards,
    layout,
    theme,
    columns,
    columnGap,
    rowGap,
    isImg,
    imgPos,
    imgHeight,
    isTab,
   
  } = attributes;
 

  const [device, setDevice] = useState("desktop");



  const onAddCard = () => {
    const newCards = [
      ...cards,
      {
        background: cards?.[0]?.background || {
          color: "#fff",
        },
        img: "",
        title: `Title of the ${cards?.length + 1} number card`,
        desc: `Description of the ${cards?.length + 1} number card`,
        btnLabal: cards?.[0]?.btnLabal || "Button",
        btnUrl: "#",
        isBtn: true,
        cardUrl: "",
      },
    ];
    setAttributes({ cards: newCards });
  };
  function handleCardDelete(index) {
    const newCards = [...cards];
    newCards.splice(index, 1);
    setAttributes({ cards: newCards });
  }
  const onDuplicateCard = (e, index) => {
    e.preventDefault();
    const newCards = [...cards];
    newCards.splice(index, 0, cards[index]);
    setAttributes({ cards: newCards });
  };

  return (
    <>
      <PanelBody
        className="bPlPanelBody"
        title={__("Themes ", "info-cards")}
        initialOpen={true}
      >
     <ProCard pricingUrl={pricingUrl} />

      </PanelBody>

    
        
          <PanelBody
            className="bPlPanelBody"
            title={__("Add or Remove Cards", "info-cards")}
          >
            {cards.map((card, index) => {
              const {
                background,
                img,
                btnLabal,
                btnUrl,
                isBtn,
                title,
                cardUrl,
              } = card;

              return (
                <PanelBody
                  key={index}
                  className="bPlPanelBody"
                  title={title}
                  initialOpen={false}
                >
                  <Background
                    label={__("Background", "info-cards")}
                    value={background}
                    onChange={(val) => updateCard(index, "background", val)}
                    isImage={false}
                  />

                  <TextControl
                    className="mt10"
                    label={__("Card Url", "info-cards")}
                    value={cardUrl}
                    onChange={(content) =>
                      updateCard(index, "cardUrl", content)
                    }
                  />

                  {isImg && (
                    <InlineMediaUpload
                    label={__("Image Url", "info-cards")}
                      value={img}
                      onChange={(val) => updateCard(index, "img", val)}
                      placeholder={__("Enter Image URL", "info-cards")}
                    />
                  )}

                  {/* <BColor
                                        label={__("Description Color", "info-cards")}
                                        value={descColor}
                                        onChange={(val) =>
                                            updateCard(index, "descColor", val)
                                        }
                                    /> */}

                  {btnLabal && <Label>{__("Button Url:", "info-cards")}</Label>}
                  {btnLabal && (
                    <TextControl
                      value={btnUrl}
                      onChange={(content) =>
                        updateCard(index, "btnUrl", content)
                      }
                    />
                  )}

                  <ToggleControl
                    label={__("Button Show", "info-cards")}
                    className="mt10"
                    checked={isBtn}
                    onChange={(val) => updateCard(index, "isBtn", val)}
                  />

                  <PanelRow className="itemAction mt20">
                    {1 < cards?.length && (
                      <Button
                        className="removeItem"
                        onClick={() => handleCardDelete(index)}
                      >
                        <Dashicon icon="no" /> {__("Delete", "info-cards")}
                      </Button>
                    )}

                    <Button
                      className="duplicateItem"
                      onClick={(e) => onDuplicateCard(e, index)}
                    >
                      {gearIcon} {__("Duplicate", "info-cards")}
                    </Button>
                  </PanelRow>
                </PanelBody>
              );
            })}

            <div className="addItem mt15">
              <Button onClick={() => onAddCard()}>
                <Dashicon icon="plus" /> {__("Add New Card", "info-cards")}
              </Button>
            </div>
          </PanelBody>

          <PanelBody
            title={__("Layout", "info-cards")}
            className="bPlPanelBody"
            initialOpen={false}
          >
            <SelectControl
              label={__("Layout", "info-cards")}
              labelPosition="left"
              value={layout}
              onChange={(val) => {
                let deskCol = 2;
                if (val == "vertical") {
                  deskCol = 3;
                }
                setAttributes({
                  layout: val,
                  columns: { ...columns, desktop: deskCol },
                });
              }}
              options={[
                { label: __("Vertical", "info-cards"), value: "vertical" },
                { label: __("Horizontal", "info-cards"), value: "horizontal" },
              ]}
            />

            <SelectControl
              className="mt20"
              label={__("Theme", "info-cards")}
              labelPosition="left"
              value={theme}
              onChange={(val) => {
                const newCards = cards.map((card) => ({
                  ...card,
                  background: [
                    "default",
                    "theme1",
                    "theme2",
                    "theme3",
                  ].includes(val)
                    ? { color: "#fff" }
                    : { color: "#570DF8" },
                }));

                "default" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 3 },
                    layout: "vertical",
                    titleColor: "#000",
                    descColor: "#000",
                    isImg: true,
                    imgPos: "first",
                    cardPadding: {
                      top: "0",
                      right: "0",
                      bottom: "0",
                      left: "0",
                    },
                    btnColors: { color: "#fff", bg: "#4527a4" },
                    btnHovColors: { color: "#fff", bg: "#fe6601" },
                  });
                // updateAllCard("background", { color: "#fff" })

                "theme1" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 3 },
                    layout: "vertical",
                    titleColor: "#000",
                    descColor: "#000",
                    isImg: true,
                    imgPos: "last",
                    cardPadding: {
                      top: "0",
                      right: "0",
                      bottom: "0",
                      left: "0",
                    },
                    btnColors: { color: "#fff", bg: "#4527a4" },
                    btnHovColors: { color: "#fff", bg: "#fe6601" },
                  });
                // updateAllCard("background", { color: "#fff" })

                "theme2" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 3 },
                    layout: "vertical",
                    titleColor: "#000",
                    descColor: "#000",
                    isImg: true,
                    imgPos: "first",
                    cardPadding: {
                      top: "15px",
                      right: "15px",
                      bottom: "15px",
                      left: "15px",
                    },
                    btnColors: { color: "#fff", bg: "#4527a4" },
                    btnHovColors: { color: "#fff", bg: "#fe6601" },
                  });
                // updateAllCard("background", { color: "#fff" })

                "theme3" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 2 },
                    layout: "horizontal",
                    titleColor: "#000",
                    descColor: "#000",
                    isImg: true,
                    imgPos: "first",
                    cardPadding: {
                      top: "0",
                      right: "0",
                      bottom: "0",
                      left: "0",
                    },
                    btnColors: { color: "#fff", bg: "#4527a4" },
                    btnHovColors: { color: "#fff", bg: "#fe6601" },
                  });
                // updateAllCard("background", { color: "#fff" })

                "theme4" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 3 },
                    layout: "vertical",
                    isImg: true,
                    imgPos: "first",
                    titleColor: "#fff",
                    descColor: "#fff",
                    cardPadding: {
                      top: "0",
                      right: "0",
                      bottom: "0",
                      left: "0",
                    },
                    btnColors: { color: "#fff", bg: "#000" },
                    btnHovColors: { color: "#ffffffb3", bg: "#000000b3" },
                  });
                // updateAllCard("background", { color: "#570DF8" }));

                "theme5" === val &&
                  setAttributes({
                    cards: newCards,
                    theme: val,
                    columns: { ...columns, desktop: 3 },
                    layout: "vertical",
                    isImg: true,
                    imgPos: "first",
                    titleColor: "#fff",
                    descColor: "#fff",
                    cardPadding: {
                      top: "0",
                      right: "0",
                      bottom: "0",
                      left: "0",
                    },
                    btnColors: { color: "#fff", bg: "#000" },
                    btnHovColors: { color: "#ffffffb3", bg: "#000000b3" },
                  });

                

             
              }}
              options={[
                { label: __("Default", "info-cards"), value: "default" },
                { label: __("Theme 1", "info-cards"), value: "theme1" },
                { label: __("Theme 2", "info-cards"), value: "theme2" },
                { label: __("Theme 3", "info-cards"), value: "theme3" },
                { label: __("Theme 4", "info-cards"), value: "theme4" },
                { label: __("Theme 5", "info-cards"), value: "theme5" }
              
              ]}
            />

            <PanelRow className="mt20">
              <Label className="mb5">{__("Columns:", "info-cards")}</Label>
              <BDevice device={device} onChange={(val) => setDevice(val)} />
            </PanelRow>

            <RangeControl
              value={columns[device]}
              onChange={(val) => {
                setAttributes({ columns: { ...columns, [device]: val } });
              }}
              min={1}
              max={6}
              step={1}
              beforeIcon="grid-view"
            />

            <UnitControl
              className="mt20"
              label={__("Column Gap", "info-cards")}
              labelPosition="left"
              value={columnGap}
              onChange={(val) => setAttributes({ columnGap: val })}
            />

            <UnitControl
              className="mt20"
              label={__("Row Gap", "info-cards")}
              labelPosition="left"
              value={rowGap}
              onChange={(val) => setAttributes({ rowGap: val })}
            />
          </PanelBody>

          <PanelBody
            title={__("Elements", "info-cards")}
            className="bPlPanelBody"
            initialOpen={false}
          >
            <ToggleControl
              help={__("Open Card Url In New Tab", "info-cards")}
              label={__("Open In New Tab", "info-cards")}
              checked={isTab}
              onChange={(val) => setAttributes({ isTab: val })}
            />

            <ToggleControl
              className="mt10"
              label={__("Show Image", "info-cards")}
              checked={isImg}
              onChange={(val) => setAttributes({ isImg: val })}
            />

            {isImg && (
              <>
                <SelectControl
                  className="mt20"
                  label={__("Image Position", "info-cards")}
                  labelPosition="left"
                  value={imgPos}
                  onChange={(val) => setAttributes({ imgPos: val })}
                  options={[
                    {
                      label: "vertical" === layout ? __("Top", "info-cards") : __("Left", "info-cards"),
                      value: "first",
                    },
                    {
                      label: "vertical" === layout ? __("Bottom", "info-cards") : __("Right", "info-cards"),
                      value: "last",
                    },
                  ]}
                />

                <UnitControl
                  className="mt20"
                  label={__("Image Height", "info-cards")}
                  labelPosition="left"
                  value={imgHeight}
                  onChange={(val) => setAttributes({ imgHeight: val })}
                />
              </>
            )}
          </PanelBody>
     <ProCard pricingUrl={pricingUrl} />

        </>
     

     
    
  );
};

export default General;
