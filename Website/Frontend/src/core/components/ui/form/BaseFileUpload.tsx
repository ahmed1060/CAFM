import { useTranslation } from "react-i18next";
import {
  Box,
  Button,
  FileUpload,
  Icon,
  type FileUploadRootProps,
} from "@chakra-ui/react";
import { LuUpload } from "react-icons/lu";

interface BaseFileUploadProps extends FileUploadRootProps {
  label?: string;
}
export default function BaseFileUpload({
  label,
  ...props
}: BaseFileUploadProps) {
  const { t } = useTranslation();
  return (
    <FileUpload.Root alignItems="stretch" {...props}>
      <FileUpload.HiddenInput />
      <FileUpload.Dropzone minH="150px">
        <Icon size="2xl" color="gray.500">
          <LuUpload />
        </Icon>
        <FileUpload.DropzoneContent>
          <Box>{label || t("form.drop_files")}</Box>
          <Button size="xs" variant="outline" pointerEvents="none">
            <LuUpload /> {t("form.browse_files")}
          </Button>
        </FileUpload.DropzoneContent>
      </FileUpload.Dropzone>
      <FileUpload.List />
    </FileUpload.Root>
  );
}
