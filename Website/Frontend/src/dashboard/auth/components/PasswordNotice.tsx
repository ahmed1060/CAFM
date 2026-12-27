import { Button, Heading, Stack, Text } from "@chakra-ui/react";
import { Link } from "react-router";

type PasswordNoticeProps = {
  title: string;
  text: string;
  action: { label: string; to: string };
};

/** What a password page says when there is no form to fill: sent, done, or a dead link. */
const PasswordNotice = ({ title, text, action }: PasswordNoticeProps) => (
  <Stack gap={4} role="status">
    <Heading size="lg" color="gray.800">
      {title}
    </Heading>
    <Text color="gray.600">{text}</Text>
    <Button asChild colorPalette="brand">
      <Link to={action.to}>{action.label}</Link>
    </Button>
  </Stack>
);

export default PasswordNotice;
