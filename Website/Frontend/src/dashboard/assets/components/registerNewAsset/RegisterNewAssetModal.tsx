import { message } from "@/core/lib/zodMessage";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseSteps from "@/core/components/ui/steps/BaseSteps";
import { Button, IconButton } from "@chakra-ui/react";
import React, { useEffect } from "react";
import { FaPlus } from "react-icons/fa6";
import StepOne from "./StepOne";
import StepTwo from "./StepTwo";
import StepThree from "./StepThree";
import { useForm, FormProvider, useWatch } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import * as z from "zod";
import {
  industrialDefaults,
  industrialShape,
  INDUSTRIAL_STEP_FIELDS,
  refineIndustrial,
  withIndustrialPayload,
} from "../../industrial/industrialForm";
import { useAddAsset, useUpdateAsset } from "../../hooks/assetsMutations";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router";
import { LuPencil } from "react-icons/lu";
import { a11yLabel } from "@/core/utils/a11y";

const assetSchema = z.object({
  category_id: z.string().min(1, message("form.required")),
  sub_category_id: z.string().optional(),
  status: z.number(),
  type_id: z.string().optional(),
  site_id: z.string().min(1, message("form.required")),
  name: z.object({
    en: z.string().min(1, message("form.required")),
    ar: z.string().min(1, message("form.required")),
  }),
  manufacturer: z.string().min(1, message("form.required")),
  model: z.string().optional(),
  location_details: z.string().min(1, message("form.required")),
  installation_date: z.string().optional(),
  warranty_expiry: z.string().optional(),
  notes: z.string().optional(),
  media: z.array(z.object({ file_url: z.string() })).optional(),
  media_uploading: z.boolean().optional(),
  // V7 / CAFM Industrial (S1)
  ...industrialShape,
}).superRefine(refineIndustrial);

export type AssetFormValues = z.infer<typeof assetSchema>;

interface RegisterNewAssetModalProps {
  asset?: any;
  triggerMode?: "button" | "controlled";
  open?: boolean;
  onOpenChange?: (open: boolean) => void;
}

export default function RegisterNewAssetModal({
  asset,
  triggerMode = "button",
  open: externalOpen,
  onOpenChange: externalOnOpenChange,
}: RegisterNewAssetModalProps) {
  const { t } = useTranslation("assets");
  const [internalOpen, setInternalOpen] = React.useState(false);

  const open = externalOpen !== undefined ? externalOpen : internalOpen;
  const setOpen = (val: boolean) => {
    if (externalOnOpenChange) {
      externalOnOpenChange(val);
    } else {
      setInternalOpen(val);
    }
  };
  const [activeStep, setActiveStep] = React.useState(0);
  const { id } = useParams();

  const methods = useForm<AssetFormValues>({
    resolver: zodResolver(assetSchema),

    defaultValues: {
      category_id: asset?.category_hierarchy?.category?.id?.toString() || "",
      sub_category_id:
        asset?.category_hierarchy?.sub_category?.id?.toString() || "",
      type_id: asset?.category_hierarchy?.type?.id?.toString() || "",
      site_id: asset?.site_id?.toString() || id || "",
      name: {
        en: asset?.name?.en || "",
        ar: "",
      },
      manufacturer: "",
      model: "",
      location_details: "",
      installation_date: "",
      warranty_expiry: "",
      notes: "",
      media: [],
      media_uploading: false,
      ...industrialDefaults(),
    },
    mode: "all",
    reValidateMode: "onChange",
  });

  const { handleSubmit, trigger, reset } = methods;

  useEffect(() => {
    if (asset) {
      reset({
        category_id: asset.category_hierarchy?.category?.id?.toString() || "",
        sub_category_id:
          asset.category_hierarchy?.sub_category?.id?.toString() || "",
        type_id: asset.category_hierarchy?.type?.id?.toString() || "",
        site_id: asset.site_id?.toString() || id || "",
        name: {
          en: asset.name?.en || "",
          ar: asset.name?.ar || "",
        },
        manufacturer: asset.manufacturer || "",
        model: asset.model || "",
        location_details: asset.location_details || "",
        installation_date: asset.installation_date || "",
        warranty_expiry: asset.warranty_expiry || "",
        notes: asset.notes || "",
        media: asset.media || [],
        media_uploading: false,
        ...industrialDefaults(asset),
      });
    } else {
      reset({
        site_id: id || "",
        media_uploading: false,
        ...industrialDefaults(),
      });
    }
  }, [asset, reset, id]);
  const steps = [
    {
      Component: StepOne,
      title: t("modals.steps.step_1"),
      fields: [
        "category_id",
        "sub_category_id",
        "type_id",
        "site_id",
        "name.en",
        "name.ar",
        "manufacturer",
        "model",
        ...INDUSTRIAL_STEP_FIELDS,
      ],
    },
    {
      Component: StepTwo,
      title: t("modals.steps.step_2"),
      fields: ["location_details", "installation_date", "warranty_expiry"],
    },
    {
      Component: StepThree,
      title: t("modals.steps.step_3"),
      fields: [],
    },
  ];
  const isMediaUploading = useWatch({
    control: methods.control,
    name: "media_uploading",
  });
  const isLastStep = activeStep === steps.length - 1;
  const isSubmitDisabled = isLastStep && !!isMediaUploading;

  const handleNext = async () => {
    const fieldsToValidate = steps[activeStep].fields as any[];
    const isValid = await trigger(fieldsToValidate, { shouldFocus: true });
    if (isValid) {
      setActiveStep((prev) => Math.min(prev + 1, steps.length - 1));
    }
  };

  const { mutate: addAsset } = useAddAsset();
  const { mutate: updateAsset } = useUpdateAsset(asset?.id?.toString());

  const onSubmit = (data: AssetFormValues) => {
    const payload = withIndustrialPayload({
      ...data,
      media_uploading: undefined,
    }) as unknown as AssetFormValues;
    if (asset) {
      updateAsset(payload);
    } else {
      addAsset(payload);
    }
    setOpen(false);
    setActiveStep(0);
    reset();
  };

  return (
    <>
      {triggerMode === "button" &&
        (asset ? (
          <IconButton aria-label={a11yLabel("edit")}
            variant="ghost"
            size="xs"
            onClick={() => setOpen(true)}
            title={t("actions.edit", "Edit")}>
            <LuPencil />
          </IconButton>
        ) : (
          <Button size="xs" onClick={() => setOpen(true)}>
            <FaPlus />
            {t("modals.register_asset")}
          </Button>
        ))}

      <BaseDialog
        title={
          asset
            ? t("modals.edit_asset", "Edit Asset")
            : t("modals.register_new_asset")
        }
        description={asset ? "" : t("modals.register_asset_desc")}
        open={open}
        onOpenChange={(details) => {
          setOpen(details.open);
          if (!details.open) {
            setActiveStep(0);
            if (!asset) reset();
          }
        }}>
        <FormProvider {...methods}>
          <form id="base-form" onSubmit={handleSubmit(onSubmit)}>
            <BaseSteps
              colorPalette="green"
              steps={steps}
              step={activeStep}
              variant="solid"
              onStepChange={setActiveStep}
              onNext={handleNext}
              nextDisabled={isSubmitDisabled}
            />
          </form>
        </FormProvider>
      </BaseDialog>
    </>
  );
}
