import { Box, HStack, Icon, Image, Spinner } from "@chakra-ui/react";
import { useRef, useState, useEffect } from "react";
import { LuUpload, LuX } from "react-icons/lu";
import { useUploadMultipleMedia } from "@/dashboard/media/hooks/mediaQueries";
import { useTranslation } from "react-i18next";
import { keyboardClick } from "@/core/utils/a11y";

interface BaseMultipleImageUploadProps {
  value: string[];
  onChange: (value: string[]) => void;
  maxFiles?: number;
  label?: string;
  uploadingText?: string;
}

export default function BaseMultipleImageUpload({
  value = [],
  onChange,
  maxFiles = 3,
  label,
  uploadingText,
}: BaseMultipleImageUploadProps) {
  const { t } = useTranslation("translation");
  const displayLabel = label || t("form.upload_photo");
  const displayUploadingText = uploadingText || t("form.uploading");

  const inputRef = useRef<HTMLInputElement>(null);
  const [previews, setPreviews] = useState<string[]>([]);

  const { mutateAsync: uploadMultipleMediaAsync, isPending: isUploading } =
    useUploadMultipleMedia();

  useEffect(() => {
    if (value && value.length > 0 && previews.length === 0) {
      setPreviews(
        value.map((m) =>
          typeof m === "string" ? m : (m as any).url || (m as any).path || m,
        ),
      );
    }
  }, [value, previews.length]);

  const handleMediaChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const selectedFiles = Array.from(e.target.files || []);
    if (!selectedFiles.length) return;

    const remainingSlots = maxFiles - previews.length;
    if (remainingSlots <= 0) return;

    const filesToAdd = selectedFiles.slice(0, remainingSlots);

    const newPreviews = filesToAdd.map((file) => URL.createObjectURL(file));
    setPreviews((prev) => [...prev, ...newPreviews]);

    const formData = new FormData();
    filesToAdd.forEach((file) => formData.append("files[]", file));

    uploadMultipleMediaAsync(formData, {
      onSuccess(data: any) {
        const paths =
          data?.data?.data?.paths || data?.data?.paths || data?.paths || [];
        onChange([...(value || []), ...paths]);
      },
    });

    if (inputRef.current) {
      inputRef.current.value = "";
    }
  };

  const removeMedia = (index: number) => {
    if (previews[index] && previews[index].startsWith("blob:")) {
      URL.revokeObjectURL(previews[index]);
    }
    setPreviews((prev) => prev.filter((_, i) => i !== index));
    onChange((value || []).filter((_, i) => i !== index));
  };

  return (
    <Box w="full">
      <input
        ref={inputRef}
        type="file"
        accept="image/*"
        multiple
        style={{ display: "none" }}
        onChange={handleMediaChange}
      />
      <HStack w="full" gap={2} alignItems="stretch" overflow="hidden">
        {previews.length < maxFiles && (
          <Box
            flex="1"
            h="200px"
            color="gray.600"
            border="2px dashed"
            borderColor="gray.300"
            display="flex"
            flexDirection="column"
            justifyContent="center"
            alignItems="center"
            cursor={isUploading ? "not-allowed" : "pointer"}
            opacity={isUploading ? 0.6 : 1}
            rounded="md"
            gap={1}
            _hover={isUploading ? undefined : { bg: "gray.50" }}
            {...keyboardClick} onClick={() => !isUploading && inputRef.current?.click()}>
            {isUploading ? (
              <Spinner size="md" color="brand.700" />
            ) : (
              <Icon size="md" as={LuUpload} />
            )}
            <Box fontWeight="medium" fontSize="sm">
              {isUploading ? displayUploadingText : displayLabel}
            </Box>
          </Box>
        )}

        {previews.map((preview, i) => (
          <Box
            key={i}
            flex="1"
            bg="gray.100"
            rounded="md"
            position="relative"
            minW="80px"
            h="200px">
            <Image
              src={preview}
              alt={`Preview ${i}`}
              objectFit="cover"
              w="full"
              h="full"
              opacity={isUploading ? 0.5 : 1}
            />
            {!isUploading && (
              <Box
                position="absolute"
                display="flex"
                w={5}
                h={5}
                alignItems="center"
                justifyContent="center"
                top={1}
                insetEnd={1}
                bg="white"
                rounded="full"
                cursor="pointer"
                boxShadow="md"
                {...keyboardClick} onClick={(e) => {
                  e.stopPropagation();
                  removeMedia(i);
                }}>
                <Icon color="red.500" as={LuX} boxSize={3} />
              </Box>
            )}
          </Box>
        ))}

        {[
          ...Array(
            Math.max(
              0,
              maxFiles -
                (previews.length < maxFiles
                  ? previews.length + 1
                  : previews.length),
            ),
          ),
        ].map((_, i) => (
          <Box
            key={`empty-${i}`}
            flex="1"
            h="200px"
            bg="gray.200"
            rounded="md"
            minW="80px"
          />
        ))}
      </HStack>
    </Box>
  );
}
