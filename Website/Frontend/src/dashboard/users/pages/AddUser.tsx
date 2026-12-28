import { Box, Button, VStack } from "@chakra-ui/react";
import SolidTopBar from "../../../core/components/layout/pages/SolidTopBar";
import PersonalInformation from "../components/PersonalInformation";
import RoleSelection from "../components/RoleSelection";
import PlatformAccess from "../components/PlatformAccess";
import { useNavigate } from "react-router";
import AccountSettings from "../components/AccountSettings";
import CompanyAndSiteAssignment from "../components/CompanyAndSiteAssignment";
import { useEffect } from "react";
import { useForm, useWatch } from "react-hook-form";
import { applyServerErrors } from "@/core/api/serverErrors";
import type {
  CreateUserPayload,
  UpdateUserPayload,
} from "../types/users.types";
import { useTranslation } from "react-i18next";
import { useCreateUser } from "../hooks/usersMutations";
import { usePermissions } from "@/core/hooks/usePermissions";

export default function AddUser() {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("users");
  const navigate = useNavigate();
  const { mutate: createUser, isPending } = useCreateUser();

  const {
    register,
    control,
    setValue,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<UpdateUserPayload>({
    defaultValues: {
      active: false,
      role: "",
      status: 3,
      site_ids: [],
      web_access: true,
      mobile_access: true,
    },
  });

  // Each role brings the boxes it starts with (IC-23): a technician or a client has the app only.
  const role = useWatch({ control, name: "role" });
  useEffect(() => {
    setValue("web_access", role !== "technician" && role !== "client_user");
    setValue("mobile_access", true);
  }, [role, setValue]);

  const onSubmit = (data: UpdateUserPayload) => {
    const payload = { ...data };
    delete payload.password_confirmation;

    createUser(payload as CreateUserPayload, {
      onSuccess: () => {
        navigate(-1);
      },
      onError: (error) => applyServerErrors(error, setError),
    });
  };

  return (
    <VStack w="full" as="form" onSubmit={handleSubmit(onSubmit)}>
      <SolidTopBar
        title={t("add_user.header.title")}
        description={t("add_user.header.description")}
      >
        <Box spaceX="2">
          <Button
            variant="outline"
            size="sm"
            type="button"
            onClick={() => navigate(-1)}
          >
            {t("add_user.actions.cancel")}
          </Button>
          <Button
            size="sm"
            bg="brand.600"
            variant="solid"
            type="submit"
            loading={isPending}
          >
            {t("add_user.actions.create")}
          </Button>
        </Box>
      </SolidTopBar>
      <Box w="full" maxW="6xl" p="5" spaceY="4">
        <PersonalInformation register={register} errors={errors} />
        <RoleSelection
          control={control}
          isDisabled={!checkPermission("users.change_role")}
        />
        <PlatformAccess control={control} errors={errors} />
        <CompanyAndSiteAssignment
          control={control}
          setValue={setValue}
          errors={errors}
          isDisabled={!checkPermission("users.assign_to_site")}
        />
        <AccountSettings
          register={register}
          control={control}
          errors={errors}
        />
      </Box>
    </VStack>
  );
}
