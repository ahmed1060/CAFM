import {
  Box,
  Spinner,
  type BoxProps,
  type SpinnerProps,
} from "@chakra-ui/react";

interface BaseLoaderProps extends BoxProps {
  size?: SpinnerProps["size"];
}
export default function BaseLoader({ size = "sm", ...props }: BaseLoaderProps) {
  return (
    <Box
      inset="0"
      bg="transparent"
      zIndex="max"
      display="flex"
      justifyContent="center"
      alignItems="center"
      {...props}
    >
      <Spinner color="teal.500" size={size} />
    </Box>
  );
}
