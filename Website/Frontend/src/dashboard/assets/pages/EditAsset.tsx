import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { message } from "@/core/lib/zodMessage";
import BaseSteps from "@/core/components/ui/steps/BaseSteps";
import { Container, Box, VStack } from "@chakra-ui/react";
import React from "react";
import StepOne from "../components/registerNewAsset/StepOne";

import StepTwo from "../components/registerNewAsset/StepTwo";
import StepThree from "../components/registerNewAsset/StepThree";
import {
  useForm,
  FormProvider,
  useWatch,
  type FieldPath,
} from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import * as z from "zod";
import {
  industrialDefaults,
  industrialShape,
  INDUSTRIAL_STEP_FIELDS,
  refineIndustrial,
  withIndustrialPayload,
} from "../industrial/industrialForm";
import { useUpdateAsset } from "../hooks/assetsMutations";
import { useGetAssetById } from "../hooks/assetsQueries";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import PageHeader from "@/core/components/layout/pages/PageHeader";
import type { AssetsType } from "../types/assets.types";

// The edit page shows the asset's site read-only (P1-34).
function StepOneEdit() {
  return <StepOne isEdit />;
}

const assetSchema = z.object({
  category_id: z.string().min(1, message("form.required")),
  sub_category_id: z.string().optional(),
  type_id: z.string().optional(),
  status: z.number(),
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

type AssetFormValues = z.infer<typeof assetSchema>;

function extractAssetFromResponse(response: unknown): AssetsType | undefined {
  let current = response as
    | { data?: unknown; id?: unknown; serial_number?: unknown }
    | undefined;

  // Handles both local and live API shapes:
  // data -> {data: asset}, data -> asset, or deeper nested data wrappers.

  for (let i = 0; i < 4 && current; i++) {
    if (
      typeof current === "object" &&
      "id" in current &&
      "serial_number" in current
    ) {
      return current as AssetsType;
    }
    if (typeof current === "object" && "data" in current && current.data) {
      current = current.data as typeof current;
      continue;
    }
    break;
  }

  return undefined;
}

function mapAssetToFormValues(asset: AssetsType): AssetFormValues {
  return {
    category_id: asset.category_hierarchy?.category?.id?.toString() || "",
    sub_category_id:
      asset.category_hierarchy?.sub_category?.id?.toString() || "",
    type_id: asset.category_hierarchy?.type?.id?.toString() || "",
    status: asset?.status,
    site_id: asset.site_id?.toString() || "",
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
    media: asset.media?.map((m) => ({ file_url: m.file_url })) || [],
    media_uploading: false,
    ...industrialDefaults(asset),
  };
}

function EditAssetForm({ asset }: { asset: AssetsType }) {
  const { t } = useTranslation("assets");
  const { id } = useParams();
  const navigate = useNavigate();
  const [activeStep, setActiveStep] = React.useState(0);

  const methods = useForm<AssetFormValues>({
    resolver: zodResolver(assetSchema),
    defaultValues: mapAssetToFormValues(asset),
    mode: "all",
    reValidateMode: "onChange",
  });

  const { handleSubmit, trigger } = methods;
  const steps = [
    {
      Component: StepOneEdit,
      title: t("modals.steps.step_1"),
      fields: [
        "category_id",
        "sub_category_id",
        "status",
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
  // const media = useWatch({ control: methods.control, name: "media" });
  const isMediaUploading = useWatch({
    control: methods.control,
    name: "media_uploading",
  });
  const isLastStep = activeStep === steps.length - 1;
  // const isSubmitDisabled = isLastStep  && ((media?.length || 0) === 0 || !!isMediaUploading);
  const isSubmitDisabled = isLastStep && !!isMediaUploading;

  const handleNext = async () => {
    const fieldsToValidate = steps[activeStep]
      .fields as FieldPath<AssetFormValues>[];
    const isValid = await trigger(fieldsToValidate, { shouldFocus: true });
    if (isValid) {
      setActiveStep((prev) => Math.min(prev + 1, steps.length - 1));
    }
  };

  const { mutate: updateAsset, isPending: isUpdating } = useUpdateAsset(id!);
  const onSubmit = (data: AssetFormValues) => {
    // Photos already attached aren't sent again (each save duplicated them): only new uploads,
    // plus the ids of the photos removed here (P1-23, FRM-05).
    const original = asset.media ?? [];
    const media = data.media ?? [];
    const kept = new Set(media.map((m) => m.file_url));
    // V7 / CAFM Industrial: the industrial fields are shaped by withIndustrialPayload (merge: wraps v2's photo payload).
    const payload = withIndustrialPayload({
      ...data,
      media: media.filter((m) => !original.some((o) => o.file_url === m.file_url)),
      removed_media_ids: original.filter((o) => !kept.has(o.file_url)).map((o) => o.id),
      media_uploading: undefined,
    }) as unknown as AssetFormValues;
    updateAsset(payload, {
      onSuccess: () => {
        navigate(`/assets/${id}`);
      },
    });
  };


  return (
    <Container>
      <PageHeader
        backButtonLabel={t("details.back_to_asset")}
        backButtonTo={`/assets/${id}`}
        title={t("edit_asset")}
        description={asset?.serial_number || ""}
      />
      <FormProvider {...methods}>
        <form id="base-form" onSubmit={handleSubmit(onSubmit)}>
          <VStack align="stretch" gap="8" py="8">
            <Box
              bg="bg.panel"
              p="10"
              borderRadius="xl"
              borderWidth="1px"
              borderColor="border.subtle"
              shadow="sm">
              <VStack align="stretch" gap="6">
                <BaseSteps
                  isUpdating={isUpdating}
                  colorPalette="green"
                  steps={steps}
                  step={activeStep}
                  variant="solid"
                  onStepChange={setActiveStep}
                  onNext={handleNext}
                  nextDisabled={isSubmitDisabled}
                />
              </VStack>
            </Box>
          </VStack>
        </form>
      </FormProvider>
    </Container>
  );
}

export default function EditAsset() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { data: assetData, isLoading, error } = useGetAssetById(id!);
  const asset = extractAssetFromResponse(assetData);

  if (isLoading) return <BaseLoader h="100vh" size="lg" />;
  if (!asset) return <LoadErrorState error={error} onBack={() => navigate("/assets")} />;

  return <EditAssetForm asset={asset} />;
}
